import { NextRequest, NextResponse } from 'next/server';
import { getPublicSupabaseConfig } from '../../../../src/lib/supabase/public-config';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { recordRequest, recordError, recordRateLimitHit, recordLatency, recordLoginSuccess, recordLoginFailure } from '../../../../src/lib/metrics';
import { laravelClientLogin, laravelClientLogout } from '../../../../src/lib/laravel-api';
import { bridgeLaravelClient, findProfileByEmail, NOT_LINKED } from '../../../../src/lib/auth/laravel-bridge';
import { LARAVEL_SESSION_COOKIE, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';
import { PORTAL_USERNAME } from '../../../../src/lib/auth/portal-username';

const ROUTE = '/api/auth/login';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const LARAVEL_UNAVAILABLE = {
  code: 'laravel_unavailable',
  error: 'Client portal sign-in is temporarily unavailable. Please try again later.',
};
const INVALID_LOGIN = { code: 'invalid_credentials', error: 'The email, username or password is incorrect.' };

export async function POST(req: NextRequest) {
  const start = Date.now();
  const ip = getClientIp(req);
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });

  const { limited, retryAfter } = strictLimiter.check(ip);
  if (limited) {
    recordRateLimitHit(ROUTE);
    log.warn('rate_limited', { ip });
    return rateLimitResponse(retryAfter);
  }

  recordRequest(ROUTE);

  const contentLength = Number(req.headers.get('content-length') ?? 0);
  if (contentLength > 4096) {
    return NextResponse.json({ error: 'Request body is too large.' }, { status: 413 });
  }

  const { url: supabaseUrl, key: publicKey } = getPublicSupabaseConfig();
  if (!supabaseUrl || !publicKey) {
    recordError(ROUTE);
    return NextResponse.json({ error: 'Service not configured.' }, { status: 503 });
  }

  const body = await req.text().catch(() => '');

  let parsed: { login?: unknown; email?: unknown; password?: unknown; device_fingerprint?: unknown } = {};
  try {
    parsed = JSON.parse(body || '{}') ?? {};
  } catch {
    parsed = {};
  }
  // `login` (email or username) from the login page; `email` still accepted from older callers.
  const rawLogin = typeof parsed.login === 'string' ? parsed.login : typeof parsed.email === 'string' ? parsed.email : '';
  const trimmedLogin = rawLogin.trim();
  const isEmail = trimmedLogin.includes('@');
  const login = isEmail ? trimmedLogin.toLowerCase() : trimmedLogin;
  const password = typeof parsed.password === 'string' ? parsed.password : '';
  const validLogin = isEmail ? validEmail.test(login) && login.length <= 320 : PORTAL_USERNAME.test(login);
  if (!validLogin || password.length < 1 || password.length > 1024) {
    return NextResponse.json({ code: 'validation_error', error: 'Enter a valid email or username and password.' }, { status: 400 });
  }

  // 1. Laravel client portal credentials (Laravel is the source of truth for client passwords).
  //    Only administrators / sub-administrators (by email) fall through to the Supabase login below.
  //    Username: Laravel only, since Supabase has no usernames.
  const laravel = await laravelClientLogin(login, password);
  if (laravel.kind === 'throttled') {
    recordLoginFailure();
    log.warn('laravel_login_throttled', { durationMs: Date.now() - start });
    return rateLimitResponse(laravel.retryAfter);
  }
  if (laravel.kind === 'inactive') {
    recordLoginFailure();
    log.warn('laravel_login_inactive', { durationMs: Date.now() - start });
    return NextResponse.json(
      { code: 'account_inactive', error: 'This account is not active yet. It is waiting for AIPT staff approval.' },
      { status: 403 },
    );
  }
  if (laravel.kind === 'ok') {
    try {
      const fingerprint = typeof parsed.device_fingerprint === 'string' ? parsed.device_fingerprint.trim().slice(0, 500) : '';
      // Always the email Laravel returns for the account, so a username login opens the same single profile.
      const bridged = await bridgeLaravelClient({
        email: laravel.email,
        fingerprint,
        ip: ip === 'unknown' ? null : ip,
        userAgent: req.headers.get('user-agent'),
        laravelToken: laravel.token,
        laravelExpiresAt: laravel.expiresAt,
      });
      if (bridged.kind !== 'session') await laravelClientLogout(laravel.token);
      if (bridged.kind === 'session') {
        recordLoginSuccess();
        recordLatency(Date.now() - start);
        log.info('laravel_login_success', { durationMs: Date.now() - start });
        return bridged.response;
      }
      if (bridged.kind === 'denied') {
        recordLoginFailure();
        log.warn('laravel_login_denied', { status: bridged.response.status, durationMs: Date.now() - start });
        return bridged.response;
      }
    } catch (cause) {
      await laravelClientLogout(laravel.token);
      recordError(ROUTE);
      log.error('laravel_bridge_failed', { error: cause instanceof Error ? cause.message : 'unknown', durationMs: Date.now() - start });
      return NextResponse.json({ error: 'Unable to complete sign-in. Please try again.' }, { status: 500 });
    }
  }

  const laravelDown = laravel.kind === 'unavailable';
  if (!isEmail) {
    recordLoginFailure();
    if (laravel.kind === 'ok') {
      // Laravel accepted the password but the email is not a client profile here (bridge 'fallback').
      log.warn('laravel_login_denied', { status: 403, durationMs: Date.now() - start });
      return NextResponse.json({ code: 'not_linked', error: NOT_LINKED }, { status: 403 });
    }
    if (laravelDown) {
      recordError(ROUTE);
      log.warn('laravel_login_unavailable', { durationMs: Date.now() - start });
      return NextResponse.json(LARAVEL_UNAVAILABLE, { status: 503 });
    }
    log.warn('laravel_login_failed', { durationMs: Date.now() - start });
    return NextResponse.json(INVALID_LOGIN, { status: 401 });
  }

  // All clients are Laravel portal clients (user decision 2026-12-17): a client account is never signed in with a
  // Supabase password, so Laravel's answer stands. An unknown email while Laravel is down may be a portal client too.
  let accountRole: string | null;
  try {
    accountRole = (await findProfileByEmail(login))?.profile.role ?? null;
  } catch (cause) {
    recordError(ROUTE);
    log.error('profile_lookup_failed', { error: cause instanceof Error ? cause.message : 'unknown', durationMs: Date.now() - start });
    return NextResponse.json({ error: 'Unable to reach the login service. Please try again.' }, { status: 503 });
  }
  if (accountRole === 'client' || (laravelDown && accountRole === null)) {
    recordLoginFailure();
    if (laravelDown) {
      recordError(ROUTE);
      log.warn('laravel_login_unavailable', { durationMs: Date.now() - start });
      return NextResponse.json(LARAVEL_UNAVAILABLE, { status: 503 });
    }
    log.warn('laravel_login_failed', { durationMs: Date.now() - start });
    return NextResponse.json(INVALID_LOGIN, { status: 401 });
  }

  // 2. Existing Supabase login (administrators and sub-administrators).
  let upstream: Response | null = null;
  try {
    upstream = await fetch(`${supabaseUrl}/functions/v1/login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        apikey: publicKey,
        'x-forwarded-for': ip,
      },
      body: JSON.stringify({ email: login, password, device_fingerprint: parsed.device_fingerprint }),
    });
  } catch {
    recordError(ROUTE);
    log.error('upstream_unreachable', { durationMs: Date.now() - start });
    return NextResponse.json(
      { error: 'Unable to reach the login service. Please try again.' },
      { status: 503 },
    );
  }

  const responseText = await upstream.text().catch(() => '{}');
  const durationMs = Date.now() - start;
  recordLatency(durationMs);

  if (upstream.status >= 400) {
    recordLoginFailure();
    log.warn('login_failed', { status: upstream.status, durationMs });
  } else {
    recordLoginSuccess();
    log.info('login_success', { durationMs });
  }

  // F2: every wrong login gets the same answer (same text, no attempts count) whatever the account type,
  // so client, staff and unknown emails cannot be told apart. The lock (423) is unchanged.
  if (upstream.status === 401) return NextResponse.json(INVALID_LOGIN, { status: 401 });

  const response = new NextResponse(responseText, {
    status: upstream.status,
    headers: { 'Content-Type': 'application/json' },
  });
  // A Supabase-password login must never inherit a Laravel token left in this browser by another client.
  if (upstream.ok) {
    response.cookies.delete(LARAVEL_TOKEN_COOKIE);
    response.cookies.delete(LARAVEL_SESSION_COOKIE);
  }
  return response;
}

import { NextRequest, NextResponse } from 'next/server';
import { getPublicSupabaseConfig } from '../../../../src/lib/supabase/public-config';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { recordRequest, recordError, recordRateLimitHit, recordLatency, recordLoginSuccess, recordLoginFailure } from '../../../../src/lib/metrics';
import { laravelClientLogin, laravelClientLogout, laravelPortalUsernameTaken } from '../../../../src/lib/laravel-api';
import { bridgeLaravelClient, NOT_LINKED, resolveLoginAuthority, type LoginAuthority } from '../../../../src/lib/auth/laravel-bridge';
import { LARAVEL_SESSION_COOKIE, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';
import type { LoginPortal } from '../../../../src/lib/auth/role-routing';
import { LOGIN_EMAIL_MAX, LOGIN_PASSWORD_MAX, PORTAL_USERNAME } from '../../../../src/lib/auth/portal-username';
import { isCrossSiteRequest } from '../../../../src/lib/same-origin';

const ROUTE = '/api/auth/login';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const LARAVEL_UNAVAILABLE = {
  code: 'laravel_unavailable',
  error: 'Client portal sign-in is temporarily unavailable. Please try again later.',
};
const INVALID_LOGIN = { code: 'invalid_credentials', error: 'The email, username or password is incorrect.' };
/** Supabase client accounts have no username (profiles.username is staff only). */
const CLIENT_EMAIL_ONLY = 'Client accounts sign in with their email address.';

export async function POST(req: NextRequest) {
  const start = Date.now();
  const ip = getClientIp(req);
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });

  // Login CSRF: another site must not be able to sign this browser in to an account of its choosing.
  if (isCrossSiteRequest(req)) {
    log.warn('cross_site_rejected');
    return NextResponse.json({ error: 'This request is not allowed.' }, { status: 403 });
  }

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

  let parsed: { login?: unknown; email?: unknown; password?: unknown; device_fingerprint?: unknown; portal?: unknown } = {};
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
  const validLogin = isEmail ? validEmail.test(login) && login.length <= LOGIN_EMAIL_MAX : PORTAL_USERNAME.test(login);
  if (!validLogin || password.length < 1 || password.length > LOGIN_PASSWORD_MAX) {
    return NextResponse.json({ code: 'validation_error', error: 'Enter a valid email or username and password.' }, { status: 400 });
  }

  // 1. Decide on the server, BEFORE any password is checked, which ONE system owns this login (trusted profiles,
  //    never the browser). /login-admin: staff only (Supabase). /login: clients only (Supabase client accounts by
  //    default; the Laravel client login API only with CLIENT_LOGIN_AUTHORITY=laravel). A "no" from that system is
  //    final: there is no fallback to the other one, and staff passwords never reach Laravel.
  const portal: LoginPortal = parsed.portal === 'admin' ? 'admin' : 'client';
  let resolved: LoginAuthority;
  try {
    resolved = await resolveLoginAuthority(login, isEmail, portal);
  } catch (cause) {
    recordError(ROUTE);
    log.error('profile_lookup_failed', { error: cause instanceof Error ? cause.message : 'unknown', durationMs: Date.now() - start });
    return NextResponse.json({ error: 'Unable to reach the login service. Please try again.' }, { status: 503 });
  }

  // Refused before any password check, and no system is asked. A login on the wrong page (a client on
  // /login-admin, staff on /login) gets the same answer as a wrong password, so neither page can be used to find
  // out which emails or usernames are staff or client accounts. With Supabase client accounts (default) every
  // username on /login gets the same hint without any lookup, so it reveals nothing either.
  if (resolved.authority === 'refused') {
    recordLoginFailure();
    log.warn('login_refused', { reason: resolved.reason, portal, durationMs: Date.now() - start });
    if (resolved.reason === 'username_not_supported') {
      return NextResponse.json({ code: 'username_not_supported', error: CLIENT_EMAIL_ONLY }, { status: 400 });
    }
    return NextResponse.json(INVALID_LOGIN, { status: 401 });
  }

  if (resolved.authority === 'laravel') return laravelLogin({ req, login, password, ip, parsed, start, log });

  // A staff username that a client portal account also uses is refused, never guessed (saving such a username
  // is blocked on /users). If Laravel cannot answer, staff can still log in (it is only a duplicate check).
  // Staff usernames only reach here from /login-admin.
  if (resolved.viaUsername && await laravelPortalUsernameTaken(login).catch(() => false)) {
    recordLoginFailure();
    log.warn('username_conflict', { durationMs: Date.now() - start });
    return NextResponse.json(INVALID_LOGIN, { status: 401 });
  }
  const signInEmail = resolved.email;

  // 2. Existing Supabase login (Edge Function `login`): password, account status (pending, suspended, deactivated,
  //    locked after 5 wrong passwords) and device checks, for staff on /login-admin and clients on /login.
  let upstream: Response | null = null;
  try {
    upstream = await fetch(`${supabaseUrl}/functions/v1/login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        apikey: publicKey,
        'x-forwarded-for': ip,
      },
      body: JSON.stringify({ email: signInEmail, password, device_fingerprint: parsed.device_fingerprint }),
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

  // Username login: after a correct password the page needs the account email for the Supabase sign-in step.
  // Only on success, so a wrong password never reveals which email a username belongs to.
  let outgoing = responseText;
  if (upstream.ok && resolved.viaUsername) {
    try {
      const parsedBody = JSON.parse(responseText) as Record<string, unknown>;
      outgoing = JSON.stringify({ ...parsedBody, sign_in_email: signInEmail });
    } catch {
      // Non-JSON success body: passed through unchanged.
    }
  }

  const response = new NextResponse(outgoing, {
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

/** Laravel client portal login (usernames and client emails). Laravel's answer is final. */
async function laravelLogin({ req, login, password, ip, parsed, start, log }: {
  req: NextRequest; login: string; password: string; ip: string;
  parsed: { device_fingerprint?: unknown }; start: number; log: ReturnType<typeof createLogger>;
}): Promise<NextResponse> {
  // The visitor's address lets Laravel count wrong passwords per address (others cannot lock this client out).
  const laravel = await laravelClientLogin(login, password, ip === 'unknown' ? null : ip);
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
  if (laravel.kind === 'unavailable') {
    recordLoginFailure();
    recordError(ROUTE);
    log.warn('laravel_login_unavailable', { durationMs: Date.now() - start });
    return NextResponse.json(LARAVEL_UNAVAILABLE, { status: 503 });
  }
  if (laravel.kind === 'invalid') {
    recordLoginFailure();
    log.warn('laravel_login_failed', { durationMs: Date.now() - start });
    return NextResponse.json(INVALID_LOGIN, { status: 401 });
  }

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
    recordLoginFailure();
    if (bridged.kind === 'denied') {
      log.warn('laravel_login_denied', { status: bridged.response.status, durationMs: Date.now() - start });
      return bridged.response;
    }
    // 'fallback': Laravel accepted the password, but its email belongs to a staff (Supabase) profile here.
    // Same identifier in both systems: refused, never signed in as staff through a client password.
    log.warn('laravel_login_denied', { status: 403, durationMs: Date.now() - start });
    return NextResponse.json({ code: 'not_linked', error: NOT_LINKED }, { status: 403 });
  } catch (cause) {
    await laravelClientLogout(laravel.token);
    recordError(ROUTE);
    log.error('laravel_bridge_failed', { error: cause instanceof Error ? cause.message : 'unknown', durationMs: Date.now() - start });
    return NextResponse.json({ error: 'Unable to complete sign-in. Please try again.' }, { status: 500 });
  }
}

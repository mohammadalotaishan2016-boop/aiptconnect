import { NextRequest, NextResponse } from 'next/server';
import { getPublicSupabaseConfig } from '../../../../src/lib/supabase/public-config';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { recordRequest, recordError, recordRateLimitHit, recordLatency, recordLoginSuccess, recordLoginFailure } from '../../../../src/lib/metrics';
import { laravelClientLogin, laravelClientLogout } from '../../../../src/lib/laravel-api';
import { bridgeLaravelClient } from '../../../../src/lib/auth/laravel-bridge';
import { LARAVEL_SESSION_COOKIE, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';

const ROUTE = '/api/auth/login';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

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

  let parsed: { email?: unknown; password?: unknown; device_fingerprint?: unknown } = {};
  try {
    parsed = JSON.parse(body || '{}') ?? {};
  } catch {
    parsed = {};
  }
  const email = typeof parsed.email === 'string' ? parsed.email.trim().toLowerCase() : '';
  const password = typeof parsed.password === 'string' ? parsed.password : '';
  if (!validEmail.test(email) || email.length > 320 || password.length < 1 || password.length > 1024) {
    return NextResponse.json({ code: 'validation_error', error: 'Enter a valid email address and password.' }, { status: 400 });
  }

  // 1. Laravel client portal credentials (Laravel is the source of truth for client passwords).
  //    'invalid' or 'unavailable' falls through to the existing Supabase login below, unchanged.
  const laravel = await laravelClientLogin(email, password);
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
      const bridged = await bridgeLaravelClient({
        email,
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

  // 2. Existing Supabase login (administrators, sub-administrators, clients with a Supabase password).
  let upstream: Response | null = null;
  try {
    upstream = await fetch(`${supabaseUrl}/functions/v1/login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        apikey: publicKey,
        'x-forwarded-for': ip,
      },
      body,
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

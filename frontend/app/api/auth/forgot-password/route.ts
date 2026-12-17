import { NextRequest, NextResponse } from 'next/server';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientForgotPassword } from '../../../../src/lib/laravel-api';
import { findProfileByEmail } from '../../../../src/lib/auth/laravel-bridge';

const ROUTE = '/api/auth/forgot-password';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const STAFF_ROLES = new Set(['administrator', 'sub_administrator']);

/**
 * POST /api/auth/forgot-password { email } -> { next: 'otp' | 'code' }
 * Administrators / sub-administrators keep the existing Supabase Email OTP (the page sends it: next = 'otp').
 * Everyone else is a Laravel portal client (or unknown): Laravel emails its reset link + code (next = 'code').
 * Laravel answers the same whether or not the account exists.
 */
export async function POST(req: NextRequest) {
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  const { limited, retryAfter } = strictLimiter.check(`forgot:${getClientIp(req)}`);
  if (limited) return rateLimitResponse(retryAfter);

  const body = (await req.json().catch(() => ({}))) as { email?: unknown };
  const email = typeof body.email === 'string' ? body.email.trim().toLowerCase() : '';
  if (!validEmail.test(email) || email.length > 255) {
    return NextResponse.json({ code: 'validation_error', error: 'Enter a valid email address.' }, { status: 400 });
  }

  let role: string | null;
  try {
    role = (await findProfileByEmail(email))?.profile.role ?? null;
  } catch (cause) {
    log.error('profile_lookup_failed', { error: cause instanceof Error ? cause.message : 'unknown' });
    return NextResponse.json({ error: 'Password reset is temporarily unavailable. Please try again later.' }, { status: 503 });
  }
  if (role && STAFF_ROLES.has(role)) return NextResponse.json({ next: 'otp' });

  const result = await laravelClientForgotPassword(email);
  if (result.kind === 'ok') return NextResponse.json({ next: 'code' });
  if (result.kind === 'throttled') {
    return NextResponse.json({ error: result.message }, { status: 429, headers: { 'Retry-After': String(result.retryAfter) } });
  }
  if (result.kind === 'invalid') {
    return NextResponse.json({ code: 'validation_error', error: result.errors.email?.[0] ?? 'Enter a valid email address.' }, { status: 400 });
  }
  log.error('client_forgot_unavailable');
  return NextResponse.json(
    { code: 'laravel_unavailable', error: 'Password reset is temporarily unavailable. Please try again later.' },
    { status: 503 },
  );
}

import { NextRequest, NextResponse } from 'next/server';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientForgotPassword } from '../../../../src/lib/laravel-api';
import { findProfileByEmail } from '../../../../src/lib/auth/laravel-bridge';
import { clientLoginAuthority } from '../../../../src/lib/auth/laravel-session';
import {
  RECOVERY_MIN_MS, RESET_CODE_SENT, RESET_UNAVAILABLE, atLeast, awaitingInitialPassword, sendRecoveryOtp, usesSupabaseRecovery,
} from '../../../../src/lib/auth/password-recovery';

const ROUTE = '/api/auth/forgot-password';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * POST /api/auth/forgot-password { email } -> always { ok, message } (F1: no account type or existence is revealed).
 * Supabase accounts (administrators, sub-administrators, and clients while client login is Supabase, the default):
 * the existing Supabase Email OTP is sent from here. Only in CLIENT_LOGIN_AUTHORITY=laravel mode do other emails
 * go to Laravel. Unknown emails get nothing, with the same answer.
 * Same answer, same per-email limit and the same minimum time for every email; the next step is always /reset-password.
 */
export async function POST(req: NextRequest) {
  const start = Date.now();
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  const ipLimit = strictLimiter.check(`forgot:${getClientIp(req)}`);
  if (ipLimit.limited) return rateLimitResponse(ipLimit.retryAfter);

  const body = (await req.json().catch(() => ({}))) as { email?: unknown };
  const email = typeof body.email === 'string' ? body.email.trim().toLowerCase() : '';
  if (!validEmail.test(email) || email.length > 255) {
    return NextResponse.json({ code: 'validation_error', error: 'Enter a valid email address.' }, { status: 400 });
  }
  const emailLimit = strictLimiter.check(`forgot-email:${email}`);
  if (emailLimit.limited) return rateLimitResponse(emailLimit.retryAfter);

  try {
    const found = await findProfileByEmail(email);
    const role = found?.profile.role ?? null;
    if (usesSupabaseRecovery(role)) {
      // Task REG: an account that has not created its first password gets no code (same answer): use the invitation.
      // L5a: a code that could not be emailed answers "unavailable" (below), never "code sent".
      if (found && !(await awaitingInitialPassword(found.userId))) await sendRecoveryOtp(email);
    } else if (clientLoginAuthority() === 'laravel') {
      // Laravel answers the same for unknown / inactive emails; its own 1-per-minute limit is not passed on,
      // so the answer never differs from the staff path.
      const result = await laravelClientForgotPassword(email);
      if (result.kind === 'unavailable') log.error('client_forgot_unavailable');
    }
  } catch (cause) {
    log.error('forgot_lookup_failed', { error: cause instanceof Error ? cause.message : 'unknown' });
    await atLeast(start, RECOVERY_MIN_MS);
    return NextResponse.json({ code: 'unavailable', error: RESET_UNAVAILABLE }, { status: 503 });
  }

  await atLeast(start, RECOVERY_MIN_MS);
  return NextResponse.json({ ok: true, message: RESET_CODE_SENT });
}

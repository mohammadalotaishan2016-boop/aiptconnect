import { NextRequest, NextResponse } from 'next/server';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientForgotPassword } from '../../../../src/lib/laravel-api';
import { findProfileByEmail } from '../../../../src/lib/auth/laravel-bridge';
import {
  RECOVERY_MIN_MS, RESET_CODE_SENT, RESET_UNAVAILABLE, STAFF_ROLES, atLeast, sendStaffRecoveryOtp,
} from '../../../../src/lib/auth/password-recovery';

const ROUTE = '/api/auth/forgot-password';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * POST /api/auth/forgot-password { email } -> always { ok, message } (F1: no account type or existence is revealed).
 * Administrators / sub-administrators: the existing Supabase Email OTP is sent from here.
 * Everyone else (Laravel portal clients, unknown emails): Laravel emails its reset code.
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
    const role = (await findProfileByEmail(email))?.profile.role ?? null;
    if (role && STAFF_ROLES.has(role)) {
      await sendStaffRecoveryOtp(email);
    } else {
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

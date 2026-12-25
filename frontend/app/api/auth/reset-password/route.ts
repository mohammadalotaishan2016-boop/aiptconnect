import { NextRequest, NextResponse } from 'next/server';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientResetPassword } from '../../../../src/lib/laravel-api';
import { findProfileByEmail } from '../../../../src/lib/auth/laravel-bridge';
import { isStrongPassword, PASSWORD_RULES_MESSAGE } from '../../../../src/lib/auth/password-rules';
import { clientLoginAuthority } from '../../../../src/lib/auth/laravel-session';
import {
  RECOVERY_MIN_MS, RESET_CODE_INVALID, RESET_DONE, RESET_UNAVAILABLE, STAFF_ROLES, atLeast, awaitingInitialPassword,
  resetSupabasePassword, usesSupabaseRecovery,
} from '../../../../src/lib/auth/password-recovery';

const ROUTE = '/api/auth/reset-password';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * POST /api/auth/reset-password { email, token, password, password_confirmation }
 * One reset step for every account type (F1). Supabase accounts (administrators, sub-administrators, and clients
 * while client login is Supabase, the default): the six-digit Supabase Email OTP is verified here and the Supabase
 * password set. Only staff are unlocked by a reset; a locked client stays locked until an administrator unlocks it.
 * Only in CLIENT_LOGIN_AUTHORITY=laravel mode do other emails use Laravel POST /client/password/reset.
 * Wrong codes and unknown emails get the same message.
 */
export async function POST(req: NextRequest) {
  const start = Date.now();
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  const ipLimit = strictLimiter.check(`reset:${getClientIp(req)}`);
  if (ipLimit.limited) return rateLimitResponse(ipLimit.retryAfter);
  if (Number(req.headers.get('content-length') ?? 0) > 4096) {
    return NextResponse.json({ error: 'Request body is too large.' }, { status: 413 });
  }

  const body = (await req.json().catch(() => ({}))) as Record<string, unknown>;
  const text = (value: unknown) => (typeof value === 'string' ? value : '');
  const email = text(body.email).trim().toLowerCase();
  const token = text(body.token).trim();
  const password = text(body.password);
  const confirmation = text(body.password_confirmation);
  const fields: Record<string, string> = {};
  if (!validEmail.test(email) || email.length > 255) fields.email = 'Enter a valid email address.';
  if (!token || token.length > 255) fields.token = 'Enter the verification code from the email.';
  if (!isStrongPassword(password)) fields.password = PASSWORD_RULES_MESSAGE;
  else if (password !== confirmation) fields.password_confirmation = 'The passwords do not match.';
  if (Object.keys(fields).length) {
    return NextResponse.json({ code: 'validation_error', error: Object.values(fields)[0], fields }, { status: 422 });
  }
  const emailLimit = strictLimiter.check(`reset-email:${email}`);
  if (emailLimit.limited) return rateLimitResponse(emailLimit.retryAfter);

  const reply = async (status: number, payload: Record<string, unknown>) => {
    await atLeast(start, RECOVERY_MIN_MS);
    return NextResponse.json(payload, { status });
  };

  let role: string | null;
  let awaitingInvitation = false;
  try {
    const found = await findProfileByEmail(email);
    role = found?.profile.role ?? null;
    // Task REG: the first password is created only through the set-password invitation (/invite).
    if (found && usesSupabaseRecovery(role)) awaitingInvitation = await awaitingInitialPassword(found.userId);
  } catch (cause) {
    log.error('reset_lookup_failed', { error: cause instanceof Error ? cause.message : 'unknown' });
    return reply(503, { code: 'unavailable', error: RESET_UNAVAILABLE });
  }

  if (awaitingInvitation) {
    // Same answer as a wrong code, so the account state is not revealed.
    return reply(422, { code: 'validation_error', error: RESET_CODE_INVALID, fields: { token: RESET_CODE_INVALID } });
  }

  if (usesSupabaseRecovery(role)) {
    const result = await resetSupabasePassword(email, token, password, { unlockLocked: STAFF_ROLES.has(role) })
      .catch(() => 'error' as const);
    if (result === 'ok') return reply(200, { ok: true, message: RESET_DONE });
    if (result === 'invalid') return reply(422, { code: 'validation_error', error: RESET_CODE_INVALID, fields: { token: RESET_CODE_INVALID } });
    if (result === 'weak_password') {
      const error = 'Choose a different password with letters, numbers and symbols.';
      return reply(422, { code: 'validation_error', error, fields: { password: error } });
    }
    if (result === 'unlock_failed') {
      return reply(500, { error: 'Password changed, but the account could not be unlocked. Contact an administrator.' });
    }
    log.error('supabase_reset_failed');
    return reply(503, { code: 'unavailable', error: RESET_UNAVAILABLE });
  }

  if (clientLoginAuthority() !== 'laravel') {
    // No Supabase account for this email: same answer as a wrong code.
    return reply(422, { code: 'validation_error', error: RESET_CODE_INVALID, fields: { token: RESET_CODE_INVALID } });
  }

  const clientIp = getClientIp(req);
  const result = await laravelClientResetPassword({ email, token, password, password_confirmation: confirmation }, clientIp === 'unknown' ? null : clientIp);
  if (result.kind === 'ok') {
    log.info('client_reset_success');
    return reply(200, { ok: true, message: RESET_DONE });
  }
  if (result.kind === 'invalid') {
    const laravelFields: Record<string, string> = {};
    for (const [field, messages] of Object.entries(result.errors)) laravelFields[field] = messages[0];
    const error = laravelFields.token ?? laravelFields.password ?? laravelFields.email ?? RESET_CODE_INVALID;
    return reply(422, { code: 'validation_error', error, fields: laravelFields });
  }
  if (result.kind === 'throttled') {
    // Same answer as the per-email limit above, whatever the account type.
    return rateLimitResponse(result.retryAfter);
  }
  log.error('client_reset_unavailable');
  return reply(503, { code: 'unavailable', error: RESET_UNAVAILABLE });
}

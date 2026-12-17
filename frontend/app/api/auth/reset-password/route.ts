import { NextRequest, NextResponse } from 'next/server';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientResetPassword } from '../../../../src/lib/laravel-api';

const ROUTE = '/api/auth/reset-password';
const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * POST /api/auth/reset-password { email, token, password, password_confirmation }
 * Sets a new Laravel portal-client password with the code from Laravel's reset email (POST /client/password/reset).
 * Laravel decides invalid / expired codes and password rules; its messages are shown as they are.
 */
export async function POST(req: NextRequest) {
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  const { limited, retryAfter } = strictLimiter.check(`reset:${getClientIp(req)}`);
  if (limited) return rateLimitResponse(retryAfter);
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
  if (!token || token.length > 255) fields.token = 'Enter the reset code from the email.';
  if (password.length < 8 || password.length > 255) fields.password = 'Password must be at least 8 characters.';
  else if (password !== confirmation) fields.password_confirmation = 'The passwords do not match.';
  if (Object.keys(fields).length) {
    return NextResponse.json({ code: 'validation_error', error: Object.values(fields)[0], fields }, { status: 422 });
  }

  const result = await laravelClientResetPassword({ email, token, password, password_confirmation: confirmation });
  if (result.kind === 'ok') {
    log.info('client_reset_success');
    return NextResponse.json({ ok: true, message: result.message || 'Password reset successfully. Log in with the new password.' });
  }
  if (result.kind === 'invalid') {
    const laravelFields: Record<string, string> = {};
    for (const [field, messages] of Object.entries(result.errors)) laravelFields[field] = messages[0];
    log.warn('client_reset_invalid', { fields: Object.keys(laravelFields) });
    const error = laravelFields.token ?? laravelFields.password ?? laravelFields.email ?? result.message;
    return NextResponse.json({ code: 'validation_error', error, fields: laravelFields }, { status: 422 });
  }
  if (result.kind === 'throttled') {
    return NextResponse.json({ error: result.message }, { status: 429, headers: { 'Retry-After': String(result.retryAfter) } });
  }
  log.error('client_reset_unavailable');
  return NextResponse.json(
    { code: 'laravel_unavailable', error: 'Password reset is temporarily unavailable. Please try again later.' },
    { status: 503 },
  );
}

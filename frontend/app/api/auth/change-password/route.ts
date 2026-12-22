import { NextRequest, NextResponse } from 'next/server';
import { createClient } from '@supabase/supabase-js';
import { createAdminClient, createServerClient } from '../../../../src/lib/supabase/server';
import { getPublicSupabaseConfig } from '../../../../src/lib/supabase/public-config';
import { strictLimiter, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { isCrossSiteRequest } from '../../../../src/lib/same-origin';
import { readJsonBody } from '../../../../src/lib/read-json-body';
import { isStrongPassword, PASSWORD_RULES_MESSAGE } from '../../../../src/lib/auth/password-rules';
import { LARAVEL_SESSION_COOKIE } from '../../../../src/lib/auth/laravel-session';
import { LOGIN_PATHS } from '../../../../src/lib/auth/role-routing';

export const dynamic = 'force-dynamic';

const ROUTE = '/api/auth/change-password';
const MAX_BODY_BYTES = 4096;
const FIELD_MAX = 255;
const headers = { 'Cache-Control': 'private, no-store' };

const NOT_SIGNED_IN = 'Your session has ended. Please log in again.';
const UNAVAILABLE = 'Unable to change your password right now. Please try again.';
/** Laravel-login clients: their password lives in Laravel, which this app cannot change yet (user decision 3a). */
const USE_FORGOT_PASSWORD = 'Your password is managed by the client portal. To change it, use Forgot password on the login page.';
const WRONG_CURRENT = 'Your current password is incorrect.';
const SAME_PASSWORD = 'Choose a password different from your current one.';

type Signed =
  | { kind: 'none' }
  | { kind: 'laravel' }
  | { kind: 'supabase'; userId: string; email: string };

/** Who is asking, from the session cookie only (never from the request body). */
async function signedInUser(req: NextRequest): Promise<Signed> {
  const supabase = await createServerClient();
  const { data, error } = await supabase.auth.getUser();
  if (error || !data.user?.email) return { kind: 'none' };
  if (req.cookies.get(LARAVEL_SESSION_COOKIE)?.value) return { kind: 'laravel' };
  return { kind: 'supabase', userId: data.user.id, email: data.user.email.toLowerCase() };
}

/** GET: which form the page shows ('supabase' = change password here, 'laravel' = use Forgot password). */
export async function GET(req: NextRequest) {
  try {
    const user = await signedInUser(req);
    if (user.kind === 'none') return NextResponse.json({ error: NOT_SIGNED_IN }, { status: 401, headers });
    return NextResponse.json(user.kind === 'laravel' ? { mode: 'laravel', message: USE_FORGOT_PASSWORD } : { mode: 'supabase' }, { headers });
  } catch {
    return NextResponse.json({ error: UNAVAILABLE }, { status: 503, headers });
  }
}

/**
 * POST { current_password, password, password_confirmation }: the signed-in user changes their OWN password.
 * The current password is checked with a separate, throwaway sign-in (the browser session is untouched), then the
 * new password is set with the service role. Wrong current passwords are rate-limited per user (decision 2a: they do
 * not count toward the login lockout). The browser then signs out on every device (decision 1a).
 */
export async function POST(req: NextRequest) {
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  if (isCrossSiteRequest(req)) return NextResponse.json({ error: 'This request is not allowed.' }, { status: 403, headers });

  let user: Signed;
  try {
    user = await signedInUser(req);
  } catch {
    return NextResponse.json({ error: UNAVAILABLE }, { status: 503, headers });
  }
  if (user.kind === 'none') return NextResponse.json({ error: NOT_SIGNED_IN }, { status: 401, headers });
  if (user.kind === 'laravel') return NextResponse.json({ code: 'laravel_account', error: USE_FORGOT_PASSWORD }, { status: 409, headers });

  const limit = strictLimiter.check(`change-password:${user.userId}`);
  if (limit.limited) return rateLimitResponse(limit.retryAfter);

  const body = await readJsonBody(req, MAX_BODY_BYTES);
  if (body.tooLarge) return NextResponse.json({ error: 'Request body is too large.' }, { status: 413, headers });
  const input = body.value && typeof body.value === 'object' && !Array.isArray(body.value) ? body.value as Record<string, unknown> : {};
  const text = (value: unknown) => (typeof value === 'string' ? value : '');
  const current = text(input.current_password);
  const password = text(input.password);
  const confirmation = text(input.password_confirmation);

  // Every field checked at once (same rules as the page).
  const fields: Record<string, string> = {};
  if (!current) fields.current_password = 'Enter your current password.';
  else if (current.length > FIELD_MAX) fields.current_password = WRONG_CURRENT;
  if (!isStrongPassword(password)) fields.password = PASSWORD_RULES_MESSAGE;
  else if (current && password === current) fields.password = SAME_PASSWORD;
  if (!confirmation) fields.password_confirmation = 'Confirm your new password.';
  else if (password !== confirmation) fields.password_confirmation = 'The passwords do not match.';
  if (Object.keys(fields).length) {
    return NextResponse.json({ code: 'validation_error', error: Object.values(fields)[0], fields }, { status: 422, headers });
  }

  const { url, key } = getPublicSupabaseConfig();
  if (!url || !key) return NextResponse.json({ error: UNAVAILABLE }, { status: 503, headers });

  // 1. Current password: a separate sign-in that never touches the browser's cookies; its session is ended at once.
  const checker = createClient(url, key, { auth: { persistSession: false, autoRefreshToken: false } });
  const { data: checked, error: checkError } = await checker.auth.signInWithPassword({ email: user.email, password: current });
  if (checkError || checked.user?.id !== user.userId) {
    if (checkError && checkError.status && checkError.status >= 500) {
      log.error('current_password_check_failed', { status: checkError.status });
      return NextResponse.json({ error: UNAVAILABLE }, { status: 503, headers });
    }
    log.warn('current_password_wrong');
    return NextResponse.json({ code: 'validation_error', error: WRONG_CURRENT, fields: { current_password: WRONG_CURRENT } }, { status: 422, headers });
  }
  await checker.auth.signOut({ scope: 'local' }).catch(() => undefined);

  // 2. New password, for this user only.
  const admin = createAdminClient();
  const { error: updateError } = await admin.auth.admin.updateUserById(user.userId, { password });
  if (updateError) {
    if (updateError.code === 'weak_password' || updateError.code === 'same_password') {
      const error = updateError.code === 'same_password' ? SAME_PASSWORD : 'Choose a stronger password with letters, numbers and symbols.';
      return NextResponse.json({ code: 'validation_error', error, fields: { password: error } }, { status: 422, headers });
    }
    log.error('password_update_failed', { code: updateError.code ?? 'unknown' });
    return NextResponse.json({ error: UNAVAILABLE }, { status: 503, headers });
  }

  // Where the browser goes after signing out: staff to the administrator login, everyone else to the client login.
  const { data: profile } = await admin.from('profiles').select('role').eq('id', user.userId).maybeSingle();
  const staff = profile?.role === 'administrator' || profile?.role === 'sub_administrator';
  log.info('password_changed');
  return NextResponse.json({ ok: true, login_path: staff ? LOGIN_PATHS.admin : LOGIN_PATHS.client }, { headers });
}

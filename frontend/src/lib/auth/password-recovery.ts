// Server-only. Forgot-password for every account type goes through /api/auth/forgot-password and
// /api/auth/reset-password, so an email's account type cannot be told from the answers (F1).
// Supabase accounts (administrators, sub-administrators, and clients while client login is Supabase) use the
// existing Supabase Email OTP; it is sent and verified here.
import { createClient } from '@supabase/supabase-js';
import { getPublicSupabaseConfig } from '../supabase/public-config';
import { createAdminClient } from '../supabase/server';
import { clientLoginAuthority } from './laravel-session';

export const STAFF_ROLES = new Set(['administrator', 'sub_administrator']);

/**
 * Task REG: true while the account has no password yet (Existing Client registration, before the set-password
 * invitation is accepted). Such accounts get no recovery code: the first password is created only through /invite.
 * Throws on lookup errors (callers answer "unavailable").
 */
export async function awaitingInitialPassword(userId: string): Promise<boolean> {
  const { data, error } = await createAdminClient().rpc('auth_user_has_password', { p_user_id: userId });
  if (error) throw error;
  return data === false;
}

/**
 * True when this profile role resets its password in Supabase: staff always; clients while they sign in with
 * Supabase (CLIENT_LOGIN_AUTHORITY default). In 'laravel' mode clients keep the Laravel reset.
 */
export function usesSupabaseRecovery(role: string | null | undefined): role is string {
  if (!role) return false;
  return STAFF_ROLES.has(role) || (role === 'client' && clientLoginAuthority() === 'supabase');
}

/** Same text as Laravel's invalid-code answer, so staff and client failures look identical. */
export const RESET_CODE_INVALID = 'The reset code or email is not valid.';
export const RESET_CODE_SENT = 'If an account uses this email, we have sent it a verification code.';
export const RESET_DONE = 'Password reset successfully. Log in with the new password.';
export const RESET_UNAVAILABLE = 'Password reset is temporarily unavailable. Please try again later.';

/** Every forgot/reset answer takes at least this long, so the staff (Supabase) and client (Laravel) paths match. */
export const RECOVERY_MIN_MS = 1500;

export async function atLeast(start: number, ms: number): Promise<void> {
  const wait = start + ms - Date.now();
  if (wait > 0) await new Promise((resolve) => setTimeout(resolve, wait));
}

function publicClient() {
  const { url, key } = getPublicSupabaseConfig();
  if (!url || !key) throw new Error('Supabase is not configured.');
  const client = createClient(url, key, { auth: { persistSession: false, autoRefreshToken: false, detectSessionInUrl: false } });
  return { url, key, client };
}

/**
 * Sends the existing six-digit Email OTP (never creates a user). Throws when the email could not be sent (SMTP
 * failure, project email limit), so the caller never answers "code sent" for an email that was not sent (L5a).
 * Exception: Supabase's per-address resend wait ("only request this after N seconds") means a code was sent moments
 * ago and is still valid, so that keeps the normal answer. Logged by status/code only.
 */
export async function sendRecoveryOtp(email: string): Promise<void> {
  const { client } = publicClient();
  const { error } = await client.auth.signInWithOtp({ email, options: { shouldCreateUser: false } });
  if (!error) return;
  if (error.status === 429 && /only request this after/i.test(error.message)) {
    console.warn('password-recovery: OTP resend wait', error.code ?? '');
    return;
  }
  console.error('password-recovery: OTP not sent', error.status ?? '', error.code ?? '');
  throw new Error('recovery_otp_not_sent');
}

export type RecoveryResetResult = 'ok' | 'invalid' | 'weak_password' | 'unlock_failed' | 'error';

/**
 * Same steps as /forgot-password/verify-otp + /change-password, on the server: verify the OTP, set the new
 * Supabase password, then end the recovery session. `unlockLocked` (staff only) also unlocks a locked account
 * (Edge Function reset-password). Clients are never unlocked here: only an administrator unlocks a client.
 */
export async function resetSupabasePassword(
  email: string,
  code: string,
  password: string,
  { unlockLocked }: { unlockLocked: boolean },
): Promise<RecoveryResetResult> {
  if (!/^\d{6}$/.test(code)) return 'invalid';
  const { url, key, client } = publicClient();
  const verified = await client.auth.verifyOtp({ email, token: code, type: 'email' });
  const session = verified.data.session;
  if (verified.error || !session) return 'invalid';
  try {
    const updated = await client.auth.updateUser({ password });
    if (updated.error) {
      if (updated.error.code === 'weak_password' || updated.error.code === 'same_password') return 'weak_password';
      console.error('password-recovery: password not updated', updated.error.status ?? '', updated.error.code ?? '');
      return 'error';
    }
    if (!unlockLocked) return 'ok';
    const unlock = await fetch(`${url}/functions/v1/reset-password`, {
      method: 'POST',
      headers: { apikey: key, Authorization: `Bearer ${session.access_token}` },
      cache: 'no-store',
      signal: AbortSignal.timeout(15000),
    }).catch(() => null);
    if (!unlock?.ok) {
      console.error('password-recovery: unlock step failed', unlock?.status ?? 'unreachable');
      return 'unlock_failed';
    }
    return 'ok';
  } finally {
    await client.auth.signOut({ scope: 'local' }).catch(() => undefined);
  }
}

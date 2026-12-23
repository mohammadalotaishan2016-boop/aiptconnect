// Server-only: uses the service-role key. Never import from client components.
import { createServerClient as createSSRClient } from '@supabase/ssr';
import { NextResponse } from 'next/server';
import type { Database } from '../supabase/database.types';
import { createAdminClient } from '../supabase/server';
import { getPublicSupabaseConfig, SUPABASE_COOKIE_OPTIONS } from '../supabase/public-config';
import {
  clientLoginAuthority,
  LARAVEL_SESSION_COOKIE,
  LARAVEL_SESSION_MARKER_MAX_AGE,
  LARAVEL_TOKEN_COOKIE,
  laravelCookieOptions,
} from './laravel-session';
import type { LoginPortal } from './role-routing';

type BridgeInput = {
  email: string;
  fingerprint: string;
  ip: string | null;
  userAgent: string | null;
  laravelToken: string;
  laravelExpiresAt: Date;
};

/** 'fallback' = not a client profile: let the normal Supabase login decide (administrators, sub-administrators). */
export type BridgeResult = { kind: 'session'; response: NextResponse } | { kind: 'denied'; response: NextResponse } | { kind: 'fallback' };

export const NOT_LINKED = 'Your account is not set up in AIPT Connect yet. Please contact the administrator.';

/** Same codes and messages as the login Edge Function, so the login page shows the same modals. */
const STATUS_DENIALS: Record<string, { code: string; error: string; status: number }> = {
  locked: { code: 'account_locked', error: 'This account is locked after five failed attempts. Use Forgot Password to reset it or contact an administrator.', status: 423 },
  pending: { code: 'account_pending', error: 'Your account is still awaiting administrator approval.', status: 403 },
  suspended: { code: 'account_suspended', error: 'Your account has been suspended. Please contact support.', status: 403 },
  deactivated: { code: 'account_deactivated', error: 'This account is deactivated. Contact an administrator.', status: 403 },
};

function deny(code: string, error: string, status = 403): BridgeResult {
  return { kind: 'denied', response: NextResponse.json({ code, error }, { status }) };
}

/** The Supabase auth user id and profile for an email (service role), or null when there is none. Throws on errors. */
export async function findProfileByEmail(email: string) {
  const admin = createAdminClient();
  const lookup = await admin.rpc('find_auth_user_id_by_email', { p_email: email });
  if (lookup.error) throw lookup.error;
  const userId = typeof lookup.data === 'string' ? lookup.data : null;
  if (!userId) return null;
  const { data: profile, error } = await admin
    .from('profiles')
    .select('id,role,status,max_devices,client_id')
    .eq('id', userId)
    .maybeSingle();
  if (error) throw error;
  return profile ? { userId, profile } : null;
}

const isStaffRole = (role: unknown) => role === 'administrator' || role === 'sub_administrator';

/**
 * The email of the staff (administrator / sub_administrator) account with this username (profiles.username,
 * lowercase), or null. Service role; throws on lookup errors.
 */
/** The account (email + role) that owns this login username (profiles.username, any role), or null. */
async function findAccountByUsername(username: string): Promise<{ email: string; role: string | null } | null> {
  const admin = createAdminClient();
  const { data: profile, error } = await admin
    .from('profiles')
    .select('id,role')
    .eq('username', username.trim().toLowerCase())
    .maybeSingle();
  if (error) throw error;
  if (!profile) return null;
  const { data, error: userError } = await admin.auth.admin.getUserById(profile.id);
  if (userError) throw userError;
  const email = data.user?.email?.toLowerCase();
  return email ? { email, role: profile.role } : null;
}

/** Why a login is refused before any password check. */
export type LoginRefusal = 'not_staff' | 'staff_account' | 'not_client';

export type LoginAuthority =
  | { authority: 'supabase'; email: string; viaUsername: boolean }
  | { authority: 'laravel' }
  | { authority: 'refused'; reason: LoginRefusal };

/**
 * Which system checks this login's password, decided on the server BEFORE any password is checked, from trusted
 * data only (Supabase profiles), never from the browser. Exactly one system is asked; a "no" from it is final.
 * Throws on lookup errors.
 *
 * /login-admin: staff only. A staff username (profiles.username) or a staff email -> Supabase; anything else is
 * refused ('not_staff').
 *
 * /login: clients only. A staff email or staff username is refused ('staff_account'). Clients are checked by
 * clientLoginAuthority(): Supabase (default; client email, or a client username from profiles.username resolved
 * to the account email; an unknown username is refused with 'not_client') or Laravel (email or Laravel username).
 */
export async function resolveLoginAuthority(login: string, isEmail: boolean, portal: LoginPortal): Promise<LoginAuthority> {
  if (portal === 'admin') {
    if (!isEmail) {
      const account = await findAccountByUsername(login);
      return account && isStaffRole(account.role)
        ? { authority: 'supabase', email: account.email, viaUsername: true }
        : { authority: 'refused', reason: 'not_staff' };
    }
    const role = (await findProfileByEmail(login))?.profile.role;
    return isStaffRole(role) ? { authority: 'supabase', email: login, viaUsername: false } : { authority: 'refused', reason: 'not_staff' };
  }

  const viaLaravel = clientLoginAuthority() === 'laravel';
  if (!isEmail) {
    const account = await findAccountByUsername(login);
    if (account && isStaffRole(account.role)) return { authority: 'refused', reason: 'staff_account' };
    if (viaLaravel) return { authority: 'laravel' };
    return account?.role === 'client'
      ? { authority: 'supabase', email: account.email, viaUsername: true }
      : { authority: 'refused', reason: 'not_client' };
  }
  const role = (await findProfileByEmail(login))?.profile.role;
  if (isStaffRole(role)) return { authority: 'refused', reason: 'staff_account' };
  return viaLaravel ? { authority: 'laravel' } : { authority: 'supabase', email: login, viaUsername: false };
}

/**
 * Laravel has already accepted this client's email + password. Opens a normal Supabase session for the
 * EXISTING active client profile with the same email (no account is created, no password is used),
 * applies the same device limit as the login Edge Function, and stores the Laravel token in an httpOnly cookie.
 */
export async function bridgeLaravelClient(input: BridgeInput): Promise<BridgeResult> {
  const admin = createAdminClient();

  const found = await findProfileByEmail(input.email);
  if (!found) return deny('not_linked', NOT_LINKED);
  const { userId, profile } = found;
  if (profile.role !== 'client') return { kind: 'fallback' };

  if (profile.status !== 'active') {
    const denial = STATUS_DENIALS[profile.status];
    return denial
      ? deny(denial.code, denial.error, denial.status)
      : deny('account_unavailable', 'This account cannot log in. Please contact support.');
  }

  // The client dashboard also requires the profile's client record to carry the same email (ClientShell check).
  if (!profile.client_id) return deny('not_linked', NOT_LINKED);
  const { data: client } = await admin
    .from('clients')
    .select('email')
    .eq('id', profile.client_id)
    .is('deleted_at', null)
    .maybeSingle();
  if ((client?.email ?? '').trim().toLowerCase() !== input.email) return deny('not_linked', NOT_LINKED);

  // Device limit: same rule as the Edge Function; over the limit is a hard deny (no approval flow here).
  if (input.fingerprint) {
    const { count: activeCount } = await admin
      .from('devices')
      .select('id', { count: 'exact', head: true })
      .eq('user_id', userId)
      .eq('status', 'active');
    const { count: sameDevice } = await admin
      .from('devices')
      .select('id', { count: 'exact', head: true })
      .eq('user_id', userId)
      .eq('device_id', input.fingerprint)
      .eq('status', 'active');
    const foreignActive = (activeCount ?? 0) - Number((sameDevice ?? 0) > 0);
    if (foreignActive >= (profile.max_devices ?? 1)) {
      return deny('device_limit_hard', 'You have reached your maximum device limit. Please log out from an existing device or contact an administrator.');
    }
  }

  // Open the Supabase session without a password: one-time server-side magic-link token (no email is sent).
  const link = await admin.auth.admin.generateLink({ type: 'magiclink', email: input.email });
  const tokenHash = link.data?.properties?.hashed_token;
  if (link.error || !tokenHash) throw link.error ?? new Error('Session link was not created.');

  const { url, key } = getPublicSupabaseConfig();
  if (!url || !key) throw new Error('Supabase is not configured.');
  const response = NextResponse.json({ ok: true, session: 'set' });
  const supabase = createSSRClient<Database>(url, key, {
    cookieOptions: SUPABASE_COOKIE_OPTIONS,
    cookies: {
      getAll: () => [],
      setAll: (cookiesToSet) => cookiesToSet.forEach(({ name, value, options }) => response.cookies.set(name, value, options)),
    },
  });
  const verified = await supabase.auth.verifyOtp({ type: 'email', token_hash: tokenHash });
  if (verified.error || verified.data.user?.id !== userId) throw verified.error ?? new Error('Session user mismatch.');

  if (input.fingerprint) {
    const now = new Date().toISOString();
    const { data: device } = await admin
      .from('devices')
      .upsert(
        {
          user_id: userId,
          tenant_id: profile.client_id,
          device_id: input.fingerprint,
          user_agent: input.userAgent,
          ip: input.ip,
          status: 'active',
          last_seen_at: now,
        },
        { onConflict: 'user_id,device_id', ignoreDuplicates: false },
      )
      .select('id')
      .single();
    if (device) {
      await admin.from('device_sessions').insert({
        device_id: device.id,
        user_id: userId,
        auth_session_id: null,
        status: 'active',
        last_active_at: now,
      });
    }
  }

  await admin
    .from('profiles')
    .update({ failed_login_attempts: 0, last_login_at: new Date().toISOString(), last_login_ip: input.ip })
    .eq('id', userId);

  const tokenMaxAge = Math.max(1, Math.floor((input.laravelExpiresAt.getTime() - Date.now()) / 1000));
  response.cookies.set(LARAVEL_TOKEN_COOKIE, input.laravelToken, { ...laravelCookieOptions, maxAge: tokenMaxAge });
  response.cookies.set(LARAVEL_SESSION_COOKIE, '1', { ...laravelCookieOptions, maxAge: LARAVEL_SESSION_MARKER_MAX_AGE });
  return { kind: 'session', response };
}

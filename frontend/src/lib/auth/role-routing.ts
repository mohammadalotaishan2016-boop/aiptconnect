import type { SupabaseClient } from '@supabase/supabase-js';
import { awaitingPasswordSetup, PASSWORD_SETUP_MESSAGE } from './password-setup';

type ProfileRole = 'administrator' | 'client' | 'sub_administrator';

/** The two separate login pages: staff (administrator, sub_administrator; Supabase) and client portal. */
export const LOGIN_PATHS = { admin: '/login-admin', client: '/login' } as const;
/** Which login page: `/login-admin` (staff) or `/login` (clients). */
export type LoginPortal = keyof typeof LOGIN_PATHS;

/** True for client portal pages (/client-dashboard and below). */
export function isClientPagePath(pathname: string): boolean {
  return pathname === '/client-dashboard' || pathname.startsWith('/client-dashboard/');
}

/**
 * The login page for a page path: client pages -> /login, every other page -> /login-admin. Shared by middleware
 * and every sign-out (logout button, idle logout, device sign-out), so each portal returns to its own login.
 */
export function loginPathFor(pathname: string): string {
  return isClientPagePath(pathname) ? LOGIN_PATHS.client : LOGIN_PATHS.admin;
}

/** Home page for each role. Shared with middleware.ts for wrong-role redirects. */
export const destinations: Record<ProfileRole, string> = {
  administrator: '/overview',
  sub_administrator: '/overview',
  client: '/client-dashboard',
};

export async function getRoleDestination(supabase: SupabaseClient) {
  const { data: userData, error: userError } = await supabase.auth.getUser();
  if (userError || !userData.user) throw new Error('Your verified session could not be read.');

  const { data: profile, error: profileError } = await supabase
    .from('profiles')
    .select('role, status')
    .eq('id', userData.user.id)
    .single();

  if (profileError || !profile || !(profile.role in destinations)) {
    throw new Error('Your account role is not configured. Please contact an administrator.');
  }

  const role = profile.role as ProfileRole;

  if (profile.status !== 'active') {
    await supabase.auth.signOut();
    const messages: Record<string, string> = {
      pending: 'Your account is awaiting administrator approval.',
      suspended: 'Your account has been suspended. Please contact support.',
      deactivated: 'Your account is deactivated. Contact an administrator.',
      locked: 'Your account is locked. Use Forgot Password or contact an administrator.',
    };
    throw new Error(
      messages[profile.status as string] ?? 'Your account cannot log in. Please contact support.',
    );
  }
  if (awaitingPasswordSetup(userData.user)) {
    await supabase.auth.signOut();
    throw new Error(PASSWORD_SETUP_MESSAGE);
  }

  return destinations[role];
}

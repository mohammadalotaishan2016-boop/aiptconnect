// Server-only: reads the caller's profile and client permission set with the cookie session.
import { requireRole } from './guards';
import { requireLaravelClientPayload } from './auth/laravel-client-session';
import { defaultClientPermissions, type ClientPermissions, type PermissionPage } from './client-permissions';
import type { LaravelClientPayload } from './laravel-api';
import { createServerClient } from './supabase/server';

export type ClientPageViewer = { role: 'administrator' } | { role: 'client'; laravel: LaravelClientPayload };

/**
 * Allows an administrator, or a client with a valid Laravel session (same email) whose permission set
 * (shared permission map) has `view` on `page`. Throws an Error with status 401/403 and a friendly message otherwise.
 * For a client, returns the Laravel client/me payload: Laravel chose those records from the client's own token.
 */
export async function requireClientPageView(page: PermissionPage): Promise<ClientPageViewer> {
  const { user, profile } = await requireRole(['administrator', 'client']);
  if (profile.role === 'administrator') return { role: 'administrator' };
  const supabase = await createServerClient();
  const [{ data: own }, permissionSet, laravel] = await Promise.all([
    supabase.from('profiles').select('client_id').eq('id', user.id).maybeSingle(),
    supabase.from('client_permission_sets').select('permissions').eq('user_id', user.id).maybeSingle(),
    requireLaravelClientPayload(user),
  ]);
  if (!own?.client_id) throw Object.assign(Error('An approved, active client account is required.'), { status: 403 });
  if (permissionSet.error) throw Object.assign(Error('Client permissions could not be verified.'), { status: 403 });
  const permissions = (permissionSet.data?.permissions as ClientPermissions | null) ?? defaultClientPermissions();
  if (!permissions[page]?.view) throw Object.assign(Error('You do not have view permission for this page.'), { status: 403 });
  return { role: 'client', laravel };
}

// Server-only: reads the caller's profile and client permission set with the cookie session.
import type { User } from '@supabase/supabase-js';
import { requireRole } from './guards';
import { requireLaravelClientPayload } from './auth/laravel-client-session';
import { clientLoginAuthority } from './auth/laravel-session';
import { defaultClientPermissions, type ClientPermissions, type PermissionPage } from './client-permissions';
import type { LaravelClientPayload } from './laravel-api';
import { createServerClient } from './supabase/server';

/**
 * A signed-in, active client of one approved company (`tenantId` = profiles.client_id). `laravel` is the client's
 * Laravel client/me payload in Laravel login mode (CLIENT_LOGIN_AUTHORITY=laravel), otherwise null: Supabase client
 * accounts read their records through the company's Laravel links (client-laravel-records.ts).
 */
export type ClientViewer = { role: 'client'; tenantId: string; laravel: LaravelClientPayload | null };
export type ClientPageViewer = { role: 'administrator' } | ClientViewer;

/**
 * Allows an administrator, or an active client of an approved company whose permission set (shared permission
 * map) has `view` on `page`. Laravel login mode also needs a valid Laravel session for the same email.
 * Throws an Error with status 401/403 and a friendly message otherwise.
 */
export async function requireClientPageView(page: PermissionPage): Promise<ClientPageViewer> {
  const { user, profile } = await requireRole(['administrator', 'client']);
  if (profile.role === 'administrator') return { role: 'administrator' };
  return clientViewer(user, page);
}

/** Same client checks without a page permission (client-only data such as the company name in the header). */
export async function requireClientViewer(): Promise<ClientViewer> {
  const { user } = await requireRole(['client']);
  return clientViewer(user);
}

async function clientViewer(user: User, page?: PermissionPage): Promise<ClientViewer> {
  const supabase = await createServerClient();
  const [{ data: own }, permissionSet, laravel] = await Promise.all([
    supabase.from('profiles').select('client_id').eq('id', user.id).maybeSingle(),
    page ? supabase.from('client_permission_sets').select('permissions').eq('user_id', user.id).maybeSingle() : null,
    clientLoginAuthority() === 'laravel' ? requireLaravelClientPayload(user) : null,
  ]);
  if (!own?.client_id) throw Object.assign(Error('An approved, active client account is required.'), { status: 403 });
  if (page && permissionSet) {
    if (permissionSet.error) throw Object.assign(Error('Client permissions could not be verified.'), { status: 403 });
    const permissions = (permissionSet.data?.permissions as ClientPermissions | null) ?? defaultClientPermissions();
    if (!permissions[page]?.view) throw Object.assign(Error('You do not have view permission for this page.'), { status: 403 });
  }
  return { role: 'client', tenantId: own.client_id, laravel };
}

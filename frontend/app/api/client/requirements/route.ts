import { NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { defaultClientPermissions, type ClientPermissions } from '../../../../src/lib/client-permissions';
import { laravelErrorResponse, laravelGet } from '../../../../src/lib/laravel-api';
import { createServerClient } from '../../../../src/lib/supabase/server';

/** Same rules as the requirements Edge Function: administrator, or a client with requirements.view. */
async function requireRequirementsView() {
  const { user, profile } = await requireRole(['administrator', 'client']);
  if (profile.role === 'administrator') return;
  const supabase = await createServerClient();
  const [{ data: own }, permissionSet] = await Promise.all([
    supabase.from('profiles').select('client_id').eq('id', user.id).maybeSingle(),
    supabase.from('client_permission_sets').select('permissions').eq('user_id', user.id).maybeSingle(),
  ]);
  if (!own?.client_id) throw Object.assign(Error('An approved, active client account is required.'), { status: 403 });
  if (permissionSet.error) throw Object.assign(Error('Client permissions could not be verified.'), { status: 403 });
  const permissions = (permissionSet.data?.permissions as ClientPermissions | null) ?? defaultClientPermissions();
  if (!permissions.requirements?.view) throw Object.assign(Error('You do not have view permission for this page.'), { status: 403 });
}

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

type LaravelRequirement = { id: number | string; Requirements?: string | null; country?: string | null; procedure?: string | null; created_at?: string | null };

/**
 * GET /api/client/requirements — requirements catalog from Laravel for any active user.
 * Fixed to source=requirements (reference data, not tenant data); no other Laravel source is reachable here.
 * Rows are mapped to the shape the client requirements page already uses.
 */
export async function GET() {
  try {
    await requireRequirementsView();
    const body = await laravelGet('requirements');
    const rows = Array.isArray(body.data) ? (body.data as LaravelRequirement[]) : [];
    const data = rows.map(row => {
      const country = row.country?.trim() || '', procedure = row.procedure?.trim() || '';
      return {
        id: String(row.id),
        country_id: country,
        service_id: null,
        procedure_id: procedure || null,
        description: row.Requirements ?? '',
        created_at: row.created_at ?? null,
        country: country ? { id: country, name: country } : undefined,
        service: null,
        procedure: procedure ? { id: procedure, description: procedure, service_id: '' } : undefined,
      };
    });
    return NextResponse.json({ data }, { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'client requirements route');
    return NextResponse.json({ error }, { status, headers });
  }
}

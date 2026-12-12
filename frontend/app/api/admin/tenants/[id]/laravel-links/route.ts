import { NextResponse } from 'next/server';
import { createServerClient } from '../../../../../../src/lib/supabase/server';
import { can } from '../../../../../../src/lib/permissions';
import { linkErrorResponse, requireStaffPermission } from '../../../../../../src/lib/laravel-clients';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/**
 * GET /api/admin/tenants/:id/laravel-links — the tenant's live Laravel links (staff read, via RLS).
 * `can_edit` comes from the shared permission map so the UI shows write controls to administrators only.
 */
export async function GET(_request: Request, { params }: { params: Promise<{ id: string }> }) {
  try {
    const { profile } = await requireStaffPermission('view_all_clients');
    const { id } = await params;
    if (!UUID.test(id)) return NextResponse.json({ error: 'Invalid company.' }, { status: 400, headers });
    const supabase = await createServerClient();
    const { data, error } = await supabase
      .from('client_laravel_links')
      .select('id,department,laravel_client_id,laravel_client_name,confirmed_at,confirmed_by')
      .eq('tenant_id', id)
      .is('deleted_at', null)
      .order('department');
    if (error) throw error;
    return NextResponse.json({ data: data ?? [], can_edit: can(profile.role, 'approve_pending_user') }, { headers });
  } catch (cause) {
    const { error, status } = linkErrorResponse(cause, 'tenant laravel-links route');
    return NextResponse.json({ error }, { status, headers });
  }
}

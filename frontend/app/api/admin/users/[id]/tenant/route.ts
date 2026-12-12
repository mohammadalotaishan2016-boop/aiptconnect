import { NextResponse } from 'next/server';
import { createAdminClient } from '../../../../../../src/lib/supabase/server';
import { linkErrorResponse, requireStaffPermission } from '../../../../../../src/lib/laravel-clients';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
const FIX_MEMBERSHIP = "Fix this user's company membership first.";

/**
 * GET /api/admin/users/:id/tenant — the company a client user belongs to, for the "Link Laravel records" panel.
 * Staff only (shared permission map: view_all_clients). The company comes ONLY from the user's single approved
 * client_memberships row (the same rule as public.current_client_tenant_id()); profiles.client_id is never used.
 * The same rules as that function also apply here, each returning 409 with FIX_MEMBERSHIP: the client user must have
 * profile status 'active' (pending, suspended, deactivated, locked and deleted users are refused), exactly one approved
 * membership, and a company that is not deleted and has status 'Active'. Staff users are refused with 400.
 * The service-role client is used on the server only, after the staff check, because staff cannot read other
 * users' memberships through RLS.
 */
export async function GET(_request: Request, { params }: { params: Promise<{ id: string }> }) {
  try {
    await requireStaffPermission('view_all_clients');
    const { id } = await params;
    if (!UUID.test(id)) return NextResponse.json({ error: 'Invalid user.' }, { status: 400, headers });
    const admin = createAdminClient();

    const { data: profile, error: profileError } = await admin.from('profiles').select('role,status').eq('id', id).maybeSingle();
    if (profileError) throw profileError;
    if (!profile) return NextResponse.json({ error: 'User not found.' }, { status: 404, headers });
    if (profile.role !== 'client') return NextResponse.json({ error: 'Laravel links are only for client users.' }, { status: 400, headers });
    if (profile.status !== 'active') return NextResponse.json({ error: FIX_MEMBERSHIP }, { status: 409, headers });

    const { data: memberships, error: membershipError } = await admin
      .from('client_memberships').select('client_id').eq('user_id', id).eq('status', 'approved');
    if (membershipError) throw membershipError;
    if (!memberships || memberships.length !== 1) return NextResponse.json({ error: FIX_MEMBERSHIP }, { status: 409, headers });

    const { data: company, error: companyError } = await admin
      .from('clients').select('id,company_name,status').eq('id', memberships[0].client_id).eq('status', 'Active').is('deleted_at', null).maybeSingle();
    if (companyError) throw companyError;
    if (!company) return NextResponse.json({ error: FIX_MEMBERSHIP }, { status: 409, headers });

    return NextResponse.json({ data: { tenant_id: company.id, company_name: company.company_name, status: company.status } }, { headers });
  } catch (cause) {
    const { error, status } = linkErrorResponse(cause, 'user tenant route');
    return NextResponse.json({ error }, { status, headers });
  }
}

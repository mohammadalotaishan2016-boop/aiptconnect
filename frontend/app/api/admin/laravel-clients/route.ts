import { NextRequest, NextResponse } from 'next/server';
import { createServerClient } from '../../../../src/lib/supabase/server';
import {
  isLaravelDepartment, linkErrorResponse, listLaravelClients, requireStaffPermission, suggestionScore,
} from '../../../../src/lib/laravel-clients';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
const LIMIT = 50;

/**
 * GET /api/admin/laravel-clients?department=trademark&q=acme&tenant_id=<uuid>
 * Staff only (shared permission map: view_all_clients). Lists Laravel clients of ONE department for the
 * "Link Laravel records" picker. `score` is a company-name SUGGESTION only; nothing is ever linked here.
 */
export async function GET(request: NextRequest) {
  try {
    await requireStaffPermission('view_all_clients');
    const params = request.nextUrl.searchParams;
    const department = params.get('department') ?? '';
    if (!isLaravelDepartment(department)) return NextResponse.json({ error: 'Choose trademark, patent or litigation.' }, { status: 400, headers });
    const q = (params.get('q') ?? '').trim().toLowerCase().slice(0, 100);
    const tenantId = params.get('tenant_id') ?? '';

    let companyName = '';
    if (tenantId) {
      if (!UUID.test(tenantId)) return NextResponse.json({ error: 'Invalid company.' }, { status: 400, headers });
      const supabase = await createServerClient();
      const { data } = await supabase.from('clients').select('company_name').eq('id', tenantId).is('deleted_at', null).maybeSingle();
      companyName = data?.company_name ?? '';
    }

    const clients = await listLaravelClients(department);
    const scored = clients.map(client => ({ ...client, score: companyName ? suggestionScore(companyName, client.name) : 0 }));
    const matches = q
      ? scored.filter(client => client.name.toLowerCase().includes(q) || String(client.id) === q)
      : scored.filter(client => client.score >= 0.34);
    matches.sort((a, b) => b.score - a.score || a.name.localeCompare(b.name));
    return NextResponse.json({ data: matches.slice(0, LIMIT), total: matches.length, company_name: companyName || null }, { headers });
  } catch (cause) {
    const { error, status } = linkErrorResponse(cause, 'laravel-clients route');
    return NextResponse.json({ error }, { status, headers });
  }
}

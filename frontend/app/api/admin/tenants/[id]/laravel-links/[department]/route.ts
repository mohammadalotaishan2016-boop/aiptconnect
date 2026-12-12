import { NextResponse } from 'next/server';
import { z } from 'zod';
import { createServerClient } from '../../../../../../../src/lib/supabase/server';
import {
  findLaravelClient, isLaravelDepartment, linkErrorResponse, requireStaffPermission,
} from '../../../../../../../src/lib/laravel-clients';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
const bodySchema = z.object({ laravel_client_id: z.number().int().positive().max(Number.MAX_SAFE_INTEGER) }).strict();

type Params = { params: Promise<{ id: string; department: string }> };

async function readParams({ params }: Params) {
  const { id, department } = await params;
  if (!UUID.test(id)) throw Object.assign(Error('Invalid company.'), { status: 400 });
  if (!isLaravelDepartment(department)) throw Object.assign(Error('Choose trademark, patent or litigation.'), { status: 400 });
  return { tenantId: id, department };
}

/**
 * PUT /api/admin/tenants/:id/laravel-links/:department  body { laravel_client_id }
 * Administrator only (shared permission map: approve_pending_user). The Laravel record is re-read from Laravel
 * and its name comes from Laravel, never from the browser. The RPC runs with the administrator's own session
 * (auth.uid() = administrator), enforces uniqueness and writes the audit row in the same transaction.
 */
export async function PUT(request: Request, context: Params) {
  try {
    await requireStaffPermission('approve_pending_user');
    const { tenantId, department } = await readParams(context);
    const parsed = bodySchema.safeParse(await request.json().catch(() => null));
    if (!parsed.success) return NextResponse.json({ error: 'Choose a Laravel client to link.' }, { status: 400, headers });

    const record = await findLaravelClient(department, parsed.data.laravel_client_id);
    if (!record) return NextResponse.json({ error: 'That Laravel client was not found. Refresh the list and try again.' }, { status: 404, headers });

    const supabase = await createServerClient();
    const { data: linkId, error } = await supabase.rpc('save_client_laravel_link', {
      p_tenant_id: tenantId, p_department: department, p_laravel_client_id: record.id, p_laravel_client_name: record.name,
    });
    if (error) throw error;
    return NextResponse.json({ data: { id: linkId, department, laravel_client_id: record.id, laravel_client_name: record.name } }, { headers });
  } catch (cause) {
    const { error, status } = linkErrorResponse(cause, 'save laravel-link route');
    return NextResponse.json({ error }, { status, headers });
  }
}

/** DELETE /api/admin/tenants/:id/laravel-links/:department — administrator only; soft delete + audit row. */
export async function DELETE(_request: Request, context: Params) {
  try {
    await requireStaffPermission('approve_pending_user');
    const { tenantId, department } = await readParams(context);
    const supabase = await createServerClient();
    const { error } = await supabase.rpc('remove_client_laravel_link', { p_tenant_id: tenantId, p_department: department });
    if (error) throw error;
    return NextResponse.json({ data: { department, removed: true } }, { headers });
  } catch (cause) {
    const { error, status } = linkErrorResponse(cause, 'remove laravel-link route');
    return NextResponse.json({ error }, { status, headers });
  }
}

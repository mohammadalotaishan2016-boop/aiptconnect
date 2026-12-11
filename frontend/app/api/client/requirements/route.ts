import { NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { defaultClientPermissions, type ClientPermissions } from '../../../../src/lib/client-permissions';
import { laravelErrorResponse, laravelGet } from '../../../../src/lib/laravel-api';
import { toPlainText } from '../../../../src/lib/plain-text';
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

type LaravelRequirement = {
  id: number | string; Requirements?: string | null; country?: string | null; procedure?: string | null;
  approval_status?: string | null; created_at?: string | null;
};
/** Once Laravel sends approval_status, clients see approved requirements only; a row missing it is hidden. */
const isApproved = (row: LaravelRequirement) => row.approval_status?.trim().toLowerCase() === 'approved';
type LaravelCountry = { id: number | string; country_name?: string | null; code?: string | null };
type LaravelProcedure = { id: number | string; procedure_name?: string | null };
const list = <T,>(body: { data: unknown }) => (Array.isArray(body.data) ? (body.data as T[]) : []);
const key = (value: string) => value.trim().toLocaleLowerCase();

/**
 * GET /api/client/requirements — requirements catalog from Laravel for any active user.
 * Fixed to source=requirements (reference data, not tenant data); no other Laravel source is reachable here.
 * Rows are mapped to the shape the client requirements page already uses.
 */
export async function GET() {
  try {
    await requireRequirementsView();
    // One round trip each, in parallel: requirements plus the full country and procedure lists for the filters.
    const [requirementBody, countryBody, procedureBody] = await Promise.all([
      laravelGet('requirements'), laravelGet('countries'), laravelGet('procedures'),
    ]);
    const countries = list<LaravelCountry>(countryBody)
      .filter(c => c.country_name?.trim())
      .map(c => ({ id: String(c.id), name: c.country_name!.trim(), abbreviation: c.code ?? undefined }));
    const procedures = list<LaravelProcedure>(procedureBody)
      .filter(p => p.procedure_name?.trim())
      .map(p => ({ id: String(p.id), description: p.procedure_name!.trim() }));
    // Laravel requirements carry names only; link them to the lists by name (case-insensitive).
    const countryByName = new Map(countries.map(c => [key(c.name), c]));
    const procedureByName = new Map(procedures.map(p => [key(p.description), p]));
    const requirementRows = list<LaravelRequirement>(requirementBody);
    // Older Laravel (live today) sends no approval_status at all: show every row until the approval field is deployed.
    const hasApprovalField = requirementRows.some(row => 'approval_status' in row);
    const data = requirementRows.filter(row => !hasApprovalField || isApproved(row)).map(row => {
      const countryName = row.country?.trim() || '', procedureName = row.procedure?.trim() || '';
      const country = countryName ? countryByName.get(key(countryName)) ?? { id: countryName, name: countryName } : undefined;
      const procedure = procedureName ? procedureByName.get(key(procedureName)) ?? { id: procedureName, description: procedureName } : undefined;
      return {
        id: String(row.id),
        country_id: country?.id ?? '',
        procedure_id: procedure?.id ?? null,
        // Laravel stores Word HTML; send readable text (also much smaller than the HTML).
        description: toPlainText(row.Requirements),
        created_at: row.created_at ?? null,
        country,
        procedure,
      };
    });
    // Filters list only the countries and procedures used by at least one approved requirement.
    const used = <T extends { id: string },>(items: T[]) => [...new Map(items.map(item => [item.id, item])).values()];
    return NextResponse.json({
      data,
      countries: used(data.flatMap(r => (r.country ? [r.country] : []))),
      procedures: used(data.flatMap(r => (r.procedure ? [r.procedure] : []))),
    }, { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'client requirements route');
    return NextResponse.json({ error }, { status, headers });
  }
}

import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { requireClientPageView } from '../../../../src/lib/client-page-guard';
import { laravelErrorResponse } from '../../../../src/lib/laravel-api';
import {
  LARAVEL_DEPARTMENTS, PROJECT_DEPARTMENTS, fetchLaravelProjects, isLaravelDepartment,
  type LaravelDepartment, type LaravelProjectRow,
} from '../../../../src/lib/laravel-clients';
import { createServerClient } from '../../../../src/lib/supabase/server';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

// The browser may only choose the page, page size and search. Any other parameter (client_id, tenant_id,
// department, ...) is never read.
const querySchema = z.object({
  page: z.coerce.number().int().min(1).max(1_000_000).default(1),
  per_page: z.coerce.number().int().min(1).max(100).default(10),
  search: z.string().trim().max(100).optional(),
});

/**
 * GET /api/client/laravel-projects?page=&per_page=&search= — the caller's own company's AIP&T (Laravel) projects.
 *
 * 1. Shared guard: active client with projects.view (or an administrator).
 * 2. Tenant = the caller's one approved membership (`current_client_tenant_id()`, caller's own session). None: 403.
 *    Administrators have no client tenant, so they also get 403 here (by design; they use the admin pages).
 * 3. Live links are read through RLS on every request (never cached), so a removed link stops access at once.
 * 4. Only linked departments with a Laravel source (trademark today) are fetched, with the linked Laravel id.
 *
 * Response: { linked: { trademark, patent, litigation }, data: Row[], meta: { page, per_page, total }, unavailable: string[] }
 */
export async function GET(request: NextRequest) {
  try {
    await requireClientPageView('projects');

    const supabase = await createServerClient();
    const { data: tenantId, error: tenantError } = await supabase.rpc('current_client_tenant_id');
    if (tenantError) throw tenantError;
    if (!tenantId) {
      return NextResponse.json(
        { error: 'Your account is not linked to an approved company yet. Please contact AIP&T.' },
        { status: 403, headers },
      );
    }

    const search = request.nextUrl.searchParams;
    const parsed = querySchema.safeParse({
      page: search.get('page') ?? undefined,
      per_page: search.get('per_page') ?? undefined,
      search: search.get('search') ?? undefined,
    });
    if (!parsed.success) {
      return NextResponse.json(
        { error: 'Please use a valid page, page size (1 to 100) and a search of up to 100 characters.' },
        { status: 400, headers },
      );
    }
    const query = { page: parsed.data.page, per_page: parsed.data.per_page, search: parsed.data.search || undefined };

    // RLS limits this to the caller's own tenant; the tenant filter is the server-side check on top.
    const { data: links, error: linksError } = await supabase
      .from('client_laravel_links')
      .select('department,laravel_client_id')
      .eq('tenant_id', tenantId)
      .eq('status', 'active')
      .is('deleted_at', null);
    if (linksError) throw linksError;

    const linkedIds = new Map<LaravelDepartment, number>();
    for (const link of links ?? []) {
      const id = Number(link.laravel_client_id);
      if (isLaravelDepartment(link.department) && Number.isSafeInteger(id) && id > 0) linkedIds.set(link.department, id);
    }
    const linked = Object.fromEntries(LARAVEL_DEPARTMENTS.map(d => [d, linkedIds.has(d)])) as Record<LaravelDepartment, boolean>;

    const data: LaravelProjectRow[] = [];
    const unavailable: LaravelDepartment[] = [];
    let total = 0;
    for (const department of PROJECT_DEPARTMENTS) {
      const laravelClientId = linkedIds.get(department);
      if (!laravelClientId) continue;
      try {
        const page = await fetchLaravelProjects(department, laravelClientId, query);
        data.push(...page.rows);
        total += page.total;
      } catch (cause) {
        // Details stay in the server log; the browser only learns that this department could not load.
        console.error(`client laravel-projects: ${department} unavailable:`, cause instanceof Error ? cause.message : 'unknown error');
        unavailable.push(department);
      }
    }

    return NextResponse.json(
      { linked, data, meta: { page: query.page, per_page: query.per_page, total }, unavailable },
      { headers },
    );
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'client laravel-projects route');
    return NextResponse.json({ error }, { status, headers });
  }
}

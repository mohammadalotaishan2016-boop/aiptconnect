// Server-only: the signed-in client's own Laravel records for Supabase client accounts. Never import from client
// components. Which Laravel client a company may see comes only from client_laravel_links (administrator-confirmed),
// never from the browser.
import { laravelSourceRows } from './laravel-api';
import { createServerClient } from './supabase/server';

type LinkDepartment = 'trademark' | 'patent' | 'litigation';
export type OwnLaravelLinks = Partial<Record<LinkDepartment, { id: number; name: string }>>;
type LaravelRow = Record<string, unknown>;

/**
 * The client's own active Laravel links, read with the client's own session: RLS returns only the links of the
 * client's one approved company, and the query is also limited to `tenantId` (profiles.client_id), so any mismatch
 * returns no links (fails closed). Throws 403 when the links cannot be read.
 */
export async function ownLaravelLinks(tenantId: string): Promise<OwnLaravelLinks> {
  const supabase = await createServerClient();
  const { data, error } = await supabase
    .from('client_laravel_links')
    .select('department,laravel_client_id,laravel_client_name')
    .eq('tenant_id', tenantId)
    .eq('status', 'active')
    .is('deleted_at', null);
  if (error) throw Object.assign(Error('Your linked AIP&T records could not be verified.'), { status: 403 });
  const links: OwnLaravelLinks = {};
  for (const row of data ?? []) {
    links[row.department as LinkDepartment] = { id: Number(row.laravel_client_id), name: row.laravel_client_name };
  }
  return links;
}

/** Clients see approved tickets only; a ticket without approval_status is hidden (user decision, Task 07). */
const isApproved = (row: LaravelRow) => String(row.approval_status ?? '').trim().toLowerCase() === 'approved';

/**
 * Approved Laravel trademark tickets of the company's linked trademark client only, or null when the company has
 * no trademark link. Laravel offers no per-client query, so the shared ticket list is filtered here by client_id.
 */
export async function ownTrademarkTickets(tenantId: string): Promise<LaravelRow[] | null> {
  const link = (await ownLaravelLinks(tenantId)).trademark;
  if (!link) return null;
  const rows = (await laravelSourceRows('trade_mark_tickets')) as LaravelRow[];
  return rows.filter((row) => Number(row?.client_id) === link.id && isApproved(row));
}

/**
 * The company name for the client header: the linked Laravel trademark client's current name, otherwise the name
 * the administrator confirmed on the link. Null when the company has no Laravel link.
 */
export async function ownCompanyName(tenantId: string): Promise<string | null> {
  const links = await ownLaravelLinks(tenantId);
  const link = links.trademark ?? links.patent ?? links.litigation;
  if (!link) return null;
  if (links.trademark) {
    try {
      const rows = (await laravelSourceRows('trademark_clients')) as LaravelRow[];
      const name = rows.find((row) => Number(row?.id) === links.trademark!.id)?.client_name;
      if (typeof name === 'string' && name.trim()) return name.trim();
    } catch {
      // Laravel unreachable: the confirmed link name is still correct for this company.
    }
  }
  return link.name;
}

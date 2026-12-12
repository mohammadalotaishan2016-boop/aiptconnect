// Server-only: Laravel client lists per department (signed, read-only) and link helpers for L3a.
import { LaravelApiError, laravelGet } from './laravel-api';
import { requireRole } from './guards';
import { can, type PermissionAction } from './permissions';

export const LARAVEL_DEPARTMENTS = ['trademark', 'patent', 'litigation'] as const;
export type LaravelDepartment = (typeof LARAVEL_DEPARTMENTS)[number];
export const isLaravelDepartment = (value: string): value is LaravelDepartment =>
  (LARAVEL_DEPARTMENTS as readonly string[]).includes(value);

/** Each department has its own Laravel client table (trademark: clients, patent: pt_clients, litigation: li_clients). */
const SOURCE: Record<LaravelDepartment, string> = {
  trademark: 'trademark_clients',
  patent: 'patent_clients',
  litigation: 'litigation_clients',
};

export type LaravelClient = { id: number; name: string; country: string | null };

/** All active Laravel clients of one department (id + name + country only). */
export async function listLaravelClients(department: LaravelDepartment): Promise<LaravelClient[]> {
  const body = await laravelGet(SOURCE[department]);
  const rows = Array.isArray(body.data) ? (body.data as Array<Record<string, unknown>>) : [];
  return rows.flatMap(row => {
    const id = Number(row.id), name = typeof row.client_name === 'string' ? row.client_name.trim() : '';
    return Number.isSafeInteger(id) && id > 0 && name
      ? [{ id, name, country: typeof row.country === 'string' && row.country.trim() ? row.country.trim() : null }]
      : [];
  });
}

/** Re-reads one Laravel client by id from Laravel itself (never trusts a name from the browser). */
export async function findLaravelClient(department: LaravelDepartment, id: number): Promise<LaravelClient | null> {
  return (await listLaravelClients(department)).find(client => client.id === id) ?? null;
}

const normalize = (value: string) =>
  value.toLowerCase().normalize('NFKD').replace(/[^a-z0-9 ]+/g, ' ')
    .replace(/\b(co|company|corp|corporation|inc|llc|ltd|limited|est|establishment|group|the|for|and|trading)\b/g, ' ')
    .replace(/\s+/g, ' ').trim();

/** Name similarity 0..1 for SUGGESTIONS only. A suggestion never creates a link. */
export function suggestionScore(companyName: string, laravelName: string): number {
  const a = normalize(companyName), b = normalize(laravelName);
  if (!a || !b) return 0;
  if (a === b) return 1;
  const ta = new Set(a.split(' ')), tb = new Set(b.split(' '));
  const shared = [...ta].filter(token => tb.has(token)).length;
  const jaccard = shared / new Set([...ta, ...tb]).size;
  return Math.round((a.includes(b) || b.includes(a) ? Math.max(jaccard, 0.8) : jaccard) * 100) / 100;
}

/** Staff guard using the ONE shared permission map. Throws 401/403 with a friendly message. */
export async function requireStaffPermission(action: PermissionAction) {
  const result = await requireRole(['administrator', 'sub_administrator']);
  if (!can(result.profile.role, action)) {
    throw Object.assign(Error('You do not have permission to manage Laravel links.'), { status: 403 });
  }
  return result;
}

/** Maps guard, Laravel and database errors to a safe JSON message and status. */
export function linkErrorResponse(cause: unknown, logLabel: string): { error: string; status: number } {
  if (cause instanceof LaravelApiError) return { error: cause.message, status: cause.status };
  const status = (cause as { status?: number })?.status;
  if (status === 401 || status === 403 || status === 400 || status === 404) return { error: (cause as Error).message, status };
  const code = (cause as { code?: string })?.code;
  const message = (cause as { message?: string })?.message;
  if (code === '42501') return { error: 'Only an active administrator can change Laravel links.', status: 403 };
  if (code === '23505') return { error: 'This Laravel client is already linked to another company.', status: 409 };
  if (code === 'P0002') return { error: message === 'Link not found.' ? 'There is no link for this department.' : 'Company not found.', status: 404 };
  if (code === '22023') return { error: message || 'Invalid link details.', status: 400 };
  console.error(`${logLabel} error:`, message ?? cause);
  return { error: 'Unable to update Laravel links. Please try again.', status: 500 };
}

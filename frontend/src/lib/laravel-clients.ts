// Server-only: Laravel client lists per department (signed, read-only) and link helpers for L3a.
import { LaravelApiError, laravelGet } from './laravel-api';
import { requireRole } from './guards';
import { can, type PermissionAction } from './permissions';
import { BoundedTtlCache } from './bounded-ttl-cache';
import { toPlainText } from './plain-text';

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

// ---- L3a Phase 3: one linked Laravel client's own projects (read only) --------------------------

export type LaravelProjectDocument = { name: string; date: string | null };
export type LaravelProjectTimelineEvent = { kind: 'status'; from: string | null; to: string | null; date: string | null; due_date: string | null };
/** One project row exactly as the client UI receives it (same shape as Laravel's `client_projects` rows). */
export type LaravelProjectRow = {
  id: number; department: LaravelDepartment; name: string | null; aipt_ref: string | null; client_ref: string | null;
  procedure: string | null; status: string | null; country: string | null; country_code: string | null; classes: string | null;
  filing_no: string | null; filing_date: string | null; register_no: string | null; renewal_date: string | null; created_at: string | null;
  documents: LaravelProjectDocument[]; timeline: LaravelProjectTimelineEvent[];
};
export type LaravelProjectsQuery = { page: number; per_page: number; search?: string };
export type LaravelProjectsPage = { rows: LaravelProjectRow[]; total: number };

/** Departments whose `client_projects` source exists in Laravel today. */
export const PROJECT_DEPARTMENTS: readonly LaravelDepartment[] = ['trademark'];

const text = (value: unknown) => (typeof value === 'string' || typeof value === 'number' ? toPlainText(String(value)) || null : null);
const date = (value: unknown) => (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value) ? value : null);
/** File name only: the last path segment, never a folder, path or URL. */
export const fileBaseName = (value: unknown) => (text(value) ?? '').split(/[\\/]/).pop()?.trim() || null;
const list = (value: unknown) => (Array.isArray(value) ? (value as Array<Record<string, unknown>>) : []);

function toProjectRow(row: Record<string, unknown>, department: LaravelDepartment): LaravelProjectRow | null {
  const id = Number(row.id);
  if (!Number.isSafeInteger(id) || id <= 0) return null;
  return {
    id, department, name: text(row.name), aipt_ref: text(row.aipt_ref), client_ref: text(row.client_ref),
    procedure: text(row.procedure), status: text(row.status), country: text(row.country), country_code: text(row.country_code),
    classes: text(row.classes), filing_no: text(row.filing_no), filing_date: date(row.filing_date), register_no: text(row.register_no),
    renewal_date: date(row.renewal_date), created_at: date(row.created_at),
    documents: list(row.documents).flatMap(doc => {
      const name = fileBaseName(doc?.name);
      return name && !/[\\/]/.test(name) ? [{ name, date: date(doc.date) }] : [];
    }),
    timeline: list(row.timeline).flatMap(event => event?.kind === 'status'
      ? [{ kind: 'status' as const, from: text(event.from), to: text(event.to), date: date(event.date), due_date: date(event.due_date) }]
      : []),
  };
}

// Server memory cache of Laravel pages: 5 minutes per (department, Laravel id, page, per_page, search).
// Only Laravel data is cached; the caller's tenant and link are checked on every request before this is read.
const PROJECTS_TTL_MS = 5 * 60 * 1000;
const projectsCache = new BoundedTtlCache<string, LaravelProjectsPage>(500, 20_000_000);

/** Signed `client_projects` GET for one linked Laravel client (ids come from the verified link only). */
export async function fetchLaravelProjects(
  department: LaravelDepartment, laravelClientId: number, query: LaravelProjectsQuery,
): Promise<LaravelProjectsPage> {
  const key = JSON.stringify([department, laravelClientId, query.page, query.per_page, query.search ?? '']);
  const cached = projectsCache.get(key);
  if (cached) return cached;
  const body = await laravelGet('client_projects', {
    department, client_id: laravelClientId, page: query.page, per_page: query.per_page,
    ...(query.search ? { search: query.search } : {}),
  });
  if (!Array.isArray(body.data)) throw new LaravelApiError('Laravel returned an unexpected JSON response.', 502);
  const total = Number((body.meta as { total?: unknown } | undefined)?.total);
  const page: LaravelProjectsPage = {
    rows: (body.data as Array<Record<string, unknown>>).flatMap(row => toProjectRow(row ?? {}, department) ?? []),
    total: Number.isSafeInteger(total) && total >= 0 ? total : 0,
  };
  projectsCache.set(key, page, PROJECTS_TTL_MS, JSON.stringify(page).length);
  return page;
}

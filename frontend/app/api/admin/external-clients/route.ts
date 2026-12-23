import { NextRequest, NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { LaravelApiError, laravelErrorResponse, laravelGet, laravelPendingRegistrations, laravelSourceKeys } from '../../../../src/lib/laravel-api';
import { can } from '../../../../src/lib/permissions';
import { createAdminClient } from '../../../../src/lib/supabase/server';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * Client portal accounts. Readable by anyone with view_all_clients. From Laravel when it offers the `portal_clients`
 * source (no password or token fields); the current Laravel does not, so the client accounts stored in AIPTConnect
 * (Supabase profiles with role "client", not deleted, + their Auth login email) are returned instead, marked
 * `origin: 'aiptconnect'`. Read only.
 */
const PORTAL_CLIENTS = 'portal_clients';
const SUPABASE_PAGE = 1000;
/**
 * Overview "External Integration" card (Next.js-only key, not a Laravel source): the client portal accounts when the
 * connected Laravel offers `portal_clients` (GET /sources), otherwise its client records from GET /clients (all
 * departments). Read only; readable by anyone with view_all_clients. Answer: { kind, data }.
 */
const CLIENT_ACCOUNTS = 'client_accounts';
const CARD_SOURCES = new Set([PORTAL_CLIENTS, CLIENT_ACCOUNTS]);
/**
 * L5a: client portal registrations waiting for approval (Next.js-only key; Laravel GET /client/registrations/pending,
 * no password). Administrators only (approve_pending_user, same as /users -> Need approval). Read only here.
 */
const PENDING_REGISTRATIONS = 'portal_registrations_pending';
const PENDING_PER_PAGE = 100;
const PENDING_MAX_PAGES = 50;

/** Every pending registration (all pages, capped at PENDING_MAX_PAGES x PENDING_PER_PAGE rows). */
async function allPendingRegistrations() {
  const first = await laravelPendingRegistrations({ page: 1, perPage: PENDING_PER_PAGE });
  const rows = [...first.rows];
  const lastPage = Math.min(first.lastPage, PENDING_MAX_PAGES);
  for (let page = 2; page <= lastPage; page += 1) {
    rows.push(...(await laravelPendingRegistrations({ page, perPage: PENDING_PER_PAGE })).rows);
  }
  return { rows, total: first.total };
}

/**
 * AIPTConnect client portal accounts in the External Data `portal_clients` column shape (same fields as the `users`
 * service: company from the linked client, else the profile; login email and last sign-in from Auth). Country and
 * department access are not stored in AIPTConnect (null -> "—"). Never returns password or token data.
 * Server-only (service role, after the role guard). Throws on a Supabase error.
 */
async function supabasePortalAccounts(): Promise<Record<string, unknown>[]> {
  const admin = createAdminClient();
  const profiles = [];
  for (let offset = 0; ; offset += SUPABASE_PAGE) {
    const { data, error } = await admin
      .from('profiles')
      .select('id,full_name,company_name,username,status,last_login_at,created_at,client:clients(company_name)')
      .eq('role', 'client')
      .neq('status', 'deleted')
      .order('created_at', { ascending: false })
      .order('id')
      .range(offset, offset + SUPABASE_PAGE - 1);
    if (error) throw error;
    profiles.push(...data);
    if (data.length < SUPABASE_PAGE) break;
  }
  if (profiles.length === 0) return [];

  // Auth holds the login email. Read pages until every client account is found (Auth caps a page at 1000).
  const wanted = new Set(profiles.map((profile) => profile.id));
  const authUsers = new Map<string, { email?: string; last_sign_in_at?: string }>();
  for (let page = 1; ; page += 1) {
    const { data, error } = await admin.auth.admin.listUsers({ page, perPage: SUPABASE_PAGE });
    if (error) throw error;
    for (const user of data.users) if (wanted.has(user.id)) authUsers.set(user.id, user);
    if (data.users.length < SUPABASE_PAGE || authUsers.size === wanted.size) break;
  }

  return profiles.map((profile) => {
    const client = Array.isArray(profile.client) ? profile.client[0] : profile.client;
    const authUser = authUsers.get(profile.id);
    return {
      id: profile.id,
      company_name: client?.company_name || profile.company_name || null,
      username: profile.username,
      email: authUser?.email ?? null,
      contact_person: profile.full_name,
      country: null,
      status: profile.status,
      department: null,
      last_login_at: profile.last_login_at ?? authUser?.last_sign_in_at ?? null,
      created_at: profile.created_at,
    };
  });
}

/** True when Laravel's "Invalid source" answer (400) means the connected Laravel does not offer the source. */
function isUnofferedSource(cause: unknown): boolean {
  return cause instanceof LaravelApiError && cause.status === 400 && /^invalid source/i.test(cause.message);
}

export async function GET(request: NextRequest) {
  try {
    const source = request.nextUrl.searchParams.get('source') || 'all';
    // Shared server guard (throws 401/403) + shared permission map: every source is administrator only, except the
    // Overview card's client account list, which a sub-administrator may read (view_all_clients).
    const { profile } = await requireRole(['administrator', 'sub_administrator']);
    const allowed = CARD_SOURCES.has(source)
      ? can(profile.role, 'view_all_clients')
      : source === PENDING_REGISTRATIONS
        ? can(profile.role, 'approve_pending_user')
        : can(profile.role, 'use_admin_pages');
    if (!allowed) return NextResponse.json({ error: 'You do not have permission to access this resource.' }, { status: 403, headers });

    if (source === CLIENT_ACCOUNTS) {
      const kind = (await laravelSourceKeys()).has(PORTAL_CLIENTS) ? 'portal_accounts' : 'client_records';
      const body = await laravelGet(kind === 'portal_accounts' ? PORTAL_CLIENTS : 'all');
      return NextResponse.json({ kind, data: body.data }, { headers });
    }

    if (source === PENDING_REGISTRATIONS) {
      const { rows, total } = await allPendingRegistrations();
      return NextResponse.json({ data: rows, total }, { headers });
    }

    if (source === PORTAL_CLIENTS) {
      // Laravel unreachable or without the source -> the AIPTConnect accounts are still shown.
      const offered = await laravelSourceKeys().then((keys) => keys.has(PORTAL_CLIENTS)).catch(() => false);
      if (!offered) return NextResponse.json({ data: await supabasePortalAccounts(), origin: 'aiptconnect' }, { headers });
    }

    const body = await laravelGet(source);
    return NextResponse.json(body, { headers });
  } catch (cause) {
    if (isUnofferedSource(cause)) {
      // Never show Laravel's raw "Invalid source. Valid values: ..." text.
      return NextResponse.json({ error: 'This data section is not available from the connected Laravel system.' }, { status: 404, headers });
    }
    const { error, status } = laravelErrorResponse(cause, 'external-clients route');
    return NextResponse.json({ error }, { status, headers });
  }
}

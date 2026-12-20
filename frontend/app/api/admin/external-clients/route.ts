import { NextRequest, NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { laravelErrorResponse, laravelGet, laravelSourceKeys } from '../../../../src/lib/laravel-api';
import { can } from '../../../../src/lib/permissions';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/** Client portal accounts (Laravel; no password or token fields). Readable by anyone with view_all_clients. */
const PORTAL_CLIENTS = 'portal_clients';
/**
 * Overview "External Integration" card (Next.js-only key, not a Laravel source): the client portal accounts when the
 * connected Laravel offers `portal_clients` (GET /sources), otherwise its client records from GET /clients (all
 * departments). Read only; readable by anyone with view_all_clients. Answer: { kind, data }.
 */
const CLIENT_ACCOUNTS = 'client_accounts';
const CARD_SOURCES = new Set([PORTAL_CLIENTS, CLIENT_ACCOUNTS]);

export async function GET(request: NextRequest) {
  try {
    const source = request.nextUrl.searchParams.get('source') || 'all';
    // Shared server guard (throws 401/403) + shared permission map: every source is administrator only, except the
    // Overview card's client account list, which a sub-administrator may read (view_all_clients).
    const { profile } = await requireRole(['administrator', 'sub_administrator']);
    const allowed = CARD_SOURCES.has(source) ? can(profile.role, 'view_all_clients') : can(profile.role, 'use_admin_pages');
    if (!allowed) return NextResponse.json({ error: 'You do not have permission to access this resource.' }, { status: 403, headers });

    if (source === CLIENT_ACCOUNTS) {
      const kind = (await laravelSourceKeys()).has(PORTAL_CLIENTS) ? 'portal_accounts' : 'client_records';
      const body = await laravelGet(kind === 'portal_accounts' ? PORTAL_CLIENTS : 'all');
      return NextResponse.json({ kind, data: body.data }, { headers });
    }

    const body = await laravelGet(source);
    return NextResponse.json(body, { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'external-clients route');
    return NextResponse.json({ error }, { status, headers });
  }
}

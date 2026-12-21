import { NextResponse } from 'next/server';
import { requireClientPageView } from '../../../../src/lib/client-page-guard';
import { ownTrademarkTickets } from '../../../../src/lib/client-laravel-records';
import { laravelErrorResponse } from '../../../../src/lib/laravel-api';
import { toPlainText } from '../../../../src/lib/plain-text';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

type LaravelTrademark = {
  id: number | string; aiptref?: string | null; trademark_name?: string | null; class?: string | number | null;
  filing_no?: string | null; filing_date?: string | null; renewal_date?: string | null;
};

/**
 * GET /api/client/trademarks — the logged-in client's own Laravel trademark tickets (read-only).
 * Supabase client accounts (default): the APPROVED tickets of the Laravel trademark client an administrator linked
 * to the client's company (client_laravel_links); no link -> empty list.
 * Laravel login mode: from client/me with the client's own token (Laravel picks the client from the token).
 * No client or record id is ever taken from the browser. Administrators get an empty list (available=false).
 */
export async function GET() {
  try {
    const viewer = await requireClientPageView('projects');
    if (viewer.role !== 'client') return NextResponse.json({ data: [], available: false }, { headers });
    const rows = viewer.laravel
      ? (Array.isArray(viewer.laravel.trademarks) ? (viewer.laravel.trademarks as LaravelTrademark[]) : [])
      : (((await ownTrademarkTickets(viewer.tenantId)) ?? []) as LaravelTrademark[]);
    const data = rows.map(row => ({
      id: String(row.id),
      reference: toPlainText(row.aiptref) || null,
      name: toPlainText(row.trademark_name) || 'Trademark',
      class: row.class === null || row.class === undefined || row.class === '' ? null : String(row.class),
      filing_no: toPlainText(row.filing_no) || null,
      filing_date: row.filing_date ?? null,
      renewal_date: row.renewal_date ?? null,
    }));
    return NextResponse.json({ data, available: true }, { headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'client trademarks route');
    return NextResponse.json({ error, code }, { status, headers });
  }
}

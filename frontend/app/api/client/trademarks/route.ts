import { NextResponse } from 'next/server';
import { requireClientPageView } from '../../../../src/lib/client-page-guard';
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
 * Comes from client/me with the client's own token: Laravel picks the client and its trademarks from the token
 * (portal_client_access), so no client or record id is ever taken from the browser.
 * Administrators have no Laravel client token, so they get an empty list (available=false).
 */
export async function GET() {
  try {
    const viewer = await requireClientPageView('projects');
    if (viewer.role !== 'client') return NextResponse.json({ data: [], available: false }, { headers });
    const rows = Array.isArray(viewer.laravel.trademarks) ? (viewer.laravel.trademarks as LaravelTrademark[]) : [];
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

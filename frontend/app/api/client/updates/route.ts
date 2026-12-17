import { NextResponse } from 'next/server';
import { requireClientPageView } from '../../../../src/lib/client-page-guard';
import { LaravelApiError, laravelErrorResponse, laravelGet } from '../../../../src/lib/laravel-api';
import { toPlainText } from '../../../../src/lib/plain-text';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

type LaravelUpdate = {
  id: number | string; title?: string | null; section_label?: string | null; country?: string | null;
  summary?: string | null; body?: string | null; requires_acknowledgement?: number | boolean | null; published_at?: string | null;
};

/**
 * GET /api/client/updates — published Laravel client-portal updates sent to ALL clients (read-only).
 * Targeted updates are not returned until the tenant to Laravel client mapping (L2a) is decided.
 * Response: { data, available } where available=false means this Laravel server has no updates source yet.
 */
export async function GET() {
  try {
    await requireClientPageView('notifications');
    let body: { data: unknown };
    try {
      body = await laravelGet('portal_client_updates');
    } catch (cause) {
      // Older Laravel (live until the new source is uploaded) answers 400 "Invalid source": show an empty section.
      if (cause instanceof LaravelApiError && cause.status === 400) return NextResponse.json({ data: [], available: false }, { headers });
      throw cause;
    }
    const rows = Array.isArray(body.data) ? (body.data as LaravelUpdate[]) : [];
    const data = rows.map(row => ({
      id: String(row.id),
      title: toPlainText(row.title) || 'Update',
      section: toPlainText(row.section_label) || null,
      country: toPlainText(row.country) || null,
      summary: toPlainText(row.summary),
      body: toPlainText(row.body),
      requires_acknowledgement: Boolean(Number(row.requires_acknowledgement)),
      published_at: row.published_at ?? null,
    }));
    return NextResponse.json({ data, available: true }, { headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'client updates route');
    return NextResponse.json({ error, code }, { status, headers });
  }
}

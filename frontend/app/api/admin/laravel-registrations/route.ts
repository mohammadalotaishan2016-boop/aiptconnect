import { NextRequest, NextResponse } from 'next/server';
import { laravelErrorResponse } from '../../../../src/lib/laravel-api';
import { listOpenRegistrations, requireInviter } from '../../../../src/lib/laravel-registrations';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * GET /api/admin/laravel-registrations?page=1
 * Administrators only (shared permission map: invite_user). Laravel registrations that a Laravel administrator
 * approved and that do not have AIPTConnect portal access yet (L5a). Read-only; statuses are reconciled with
 * Supabase invitations on the way.
 */
export async function GET(request: NextRequest) {
  try {
    await requireInviter();
    const page = Math.max(1, Math.min(1000, Number.parseInt(request.nextUrl.searchParams.get('page') ?? '1', 10) || 1));
    const result = await listOpenRegistrations(page);
    return NextResponse.json({ data: result.rows, total: result.total, page: result.page, last_page: result.lastPage }, { headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'GET /api/admin/laravel-registrations');
    return NextResponse.json({ error: status === 500 ? 'Unable to load approved registrations. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

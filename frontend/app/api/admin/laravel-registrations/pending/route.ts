import { NextRequest, NextResponse } from 'next/server';
import { laravelErrorResponse, laravelPendingRegistrations } from '../../../../../src/lib/laravel-api';
import { requireRegistrationReviewer } from '../../../../../src/lib/laravel-registrations';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * GET /api/admin/laravel-registrations/pending?page=1&q=&country=
 * Administrators only (shared permission map: approve_pending_user). Client portal registrations waiting for
 * approval in Laravel (L5a), with every submitted field except the password.
 */
export async function GET(request: NextRequest) {
  try {
    await requireRegistrationReviewer();
    const params = request.nextUrl.searchParams;
    const page = Math.max(1, Math.min(1000, Number.parseInt(params.get('page') ?? '1', 10) || 1));
    const q = (params.get('q') ?? '').trim().slice(0, 100);
    const country = (params.get('country') ?? '').trim().slice(0, 100);
    const result = await laravelPendingRegistrations({ page, q, country });
    return NextResponse.json({ data: result.rows, total: result.total, page: result.page, last_page: result.lastPage }, { headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'GET /api/admin/laravel-registrations/pending');
    return NextResponse.json({ error: status === 500 ? 'Unable to load pending registrations. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

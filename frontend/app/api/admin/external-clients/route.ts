import { NextRequest, NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { laravelErrorResponse, laravelGet } from '../../../../src/lib/laravel-api';
import { can } from '../../../../src/lib/permissions';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/** Client portal accounts (Laravel; no password or token fields). Readable by anyone with view_all_clients. */
const PORTAL_CLIENTS = 'portal_clients';

export async function GET(request: NextRequest) {
  try {
    const source = request.nextUrl.searchParams.get('source') || 'all';
    // Shared server guard (throws 401/403) + shared permission map: every source is administrator only, except the
    // client portal account list, which a sub-administrator may read (view_all_clients) on the Overview page.
    const { profile } = await requireRole(['administrator', 'sub_administrator']);
    const allowed = source === PORTAL_CLIENTS ? can(profile.role, 'view_all_clients') : can(profile.role, 'use_admin_pages');
    if (!allowed) return NextResponse.json({ error: 'You do not have permission to access this resource.' }, { status: 403, headers });
    const body = await laravelGet(source);
    return NextResponse.json(body, { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'external-clients route');
    return NextResponse.json({ error }, { status, headers });
  }
}

import { NextRequest, NextResponse } from 'next/server';
import { laravelErrorResponse } from '../../../../../src/lib/laravel-api';
import { companyPreview, requireInviter } from '../../../../../src/lib/laravel-registrations';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * GET /api/admin/laravel-registrations/company-preview?name=...  -> { company_name, company_exists, company_users }
 * Administrators only (invite_user). Read-only hint for "Approve & send access" on a PENDING registration: does a
 * company with exactly this name already exist (existing tenant) and how many accounts use it. Sending still decides
 * the company on the server from the registration Laravel holds.
 */
export async function GET(request: NextRequest) {
  try {
    await requireInviter();
    const name = (request.nextUrl.searchParams.get('name') ?? '').trim().slice(0, 255);
    if (name.length < 2) return NextResponse.json({ company_name: name, company_exists: false, company_users: 0 }, { headers });
    return NextResponse.json(await companyPreview(name), { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'GET /api/admin/laravel-registrations/company-preview');
    return NextResponse.json({ error: status === 500 ? 'Unable to check the company. Please try again.' : error }, { status, headers });
  }
}

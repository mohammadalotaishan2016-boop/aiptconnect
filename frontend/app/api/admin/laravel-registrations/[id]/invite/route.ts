import { NextRequest, NextResponse } from 'next/server';
import { laravelErrorResponse } from '../../../../../../src/lib/laravel-api';
import {
  describeInviteOutcome, inviteRegistration, parseInviteInput, registrationInvitePreview, requireInviter,
} from '../../../../../../src/lib/laravel-registrations';
import { readJsonBody } from '../../../../../../src/lib/read-json-body';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * GET /api/admin/laravel-registrations/{id}/invite -> { company_name, company_exists, company_users }
 * Administrators only. Read-only preview for the invite window: does the registration's company already exist in
 * AIPTConnect (exact name) and how many accounts use it.
 */
export async function GET(_request: NextRequest, context: { params: Promise<{ id: string }> }) {
  try {
    await requireInviter();
    const { id } = await context.params;
    if (!/^\d{1,12}$/.test(id) || Number(id) < 1) {
      return NextResponse.json({ error: 'Registration not found.' }, { status: 404, headers });
    }
    const preview = await registrationInvitePreview(Number(id));
    if (!preview) return NextResponse.json({ error: 'This registration is not approved in Laravel or no longer exists.' }, { status: 404, headers });
    return NextResponse.json(preview, { headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'GET /api/admin/laravel-registrations/[id]/invite');
    return NextResponse.json({ error: status === 500 ? 'Unable to check the company. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

/**
 * POST /api/admin/laravel-registrations/{id}/invite  { max_devices?, invitation_message? }
 * Administrators only. Sends the existing Supabase client invitation for one APPROVED Laravel registration and
 * reports the result to Laravel (L5a). The email and the company come from Laravel, never from the request; the
 * company is matched by name or created once (resolveRegistrationCompany).
 */
export async function POST(request: NextRequest, context: { params: Promise<{ id: string }> }) {
  try {
    const caller = await requireInviter();
    const { id } = await context.params;
    if (!/^\d{1,12}$/.test(id) || Number(id) < 1) {
      return NextResponse.json({ error: 'Registration not found.' }, { status: 404, headers });
    }

    const body = await readJsonBody(request, 8_192);
    if (body.tooLarge) return NextResponse.json({ error: 'Request body is too large.' }, { status: 413, headers });
    const input = (body.value && typeof body.value === 'object' && !Array.isArray(body.value) ? body.value : {}) as Record<string, unknown>;
    const options = parseInviteInput(input);
    if ('error' in options) return NextResponse.json({ error: options.error }, { status: 400, headers });

    const described = describeInviteOutcome(await inviteRegistration(Number(id), caller, options));
    return NextResponse.json(described.body, { status: described.status, headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'POST /api/admin/laravel-registrations/[id]/invite');
    return NextResponse.json({ error: status === 500 ? 'Unable to send the invitation. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

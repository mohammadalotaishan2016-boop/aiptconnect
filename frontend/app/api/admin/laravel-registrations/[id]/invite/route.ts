import { NextRequest, NextResponse } from 'next/server';
import { laravelErrorResponse } from '../../../../../../src/lib/laravel-api';
import { inviteRegistration, registrationInvitePreview, requireInviter } from '../../../../../../src/lib/laravel-registrations';
import { readJsonBody } from '../../../../../../src/lib/read-json-body';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };
const LARAVEL_NOT_UPDATED = ' The Laravel status will update the next time this list loads.';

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
    const maxDevices = input.max_devices === undefined ? 1 : Number(input.max_devices);
    const message = typeof input.invitation_message === 'string' ? input.invitation_message.trim() : '';
    if (!Number.isInteger(maxDevices) || maxDevices < 1 || maxDevices > 10) {
      return NextResponse.json({ error: 'Max devices must be between 1 and 10.' }, { status: 400, headers });
    }
    if (message.length > 1000) return NextResponse.json({ error: 'The invitation message is too long.' }, { status: 400, headers });

    const outcome = await inviteRegistration(Number(id), caller, { maxDevices, invitationMessage: message || null });
    switch (outcome.kind) {
      case 'sent': {
        const base = (outcome.companyCreated ? 'Company added to Tenants. ' : '') + (outcome.emailDelivered
          ? `Invitation sent to ${outcome.email} (${outcome.reference}).`
          : `Invitation created for ${outcome.email} but the email could not be confirmed as delivered. Use Retry if it does not arrive.`);
        return NextResponse.json({
          ok: true, email_delivered: outcome.emailDelivered, laravel_updated: outcome.laravelUpdated,
          message: base + (outcome.laravelUpdated ? '' : LARAVEL_NOT_UPDATED),
        }, { headers });
      }
      case 'account_exists':
        return NextResponse.json({
          code: 'account_exists',
          error: `An AIPTConnect account already exists for ${outcome.email}. No new invitation was sent.`,
          laravel_updated: outcome.laravelUpdated,
        }, { status: 409, headers });
      case 'already_accepted':
        return NextResponse.json({ error: 'This client has already accepted the invitation.' }, { status: 409, headers });
      case 'not_found':
        return NextResponse.json({ error: 'This registration is not approved in Laravel or no longer exists.' }, { status: 404, headers });
      default:
        return NextResponse.json({ error: outcome.error, laravel_updated: outcome.laravelUpdated }, { status: outcome.status, headers });
    }
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, 'POST /api/admin/laravel-registrations/[id]/invite');
    return NextResponse.json({ error: status === 500 ? 'Unable to send the invitation. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

import { NextRequest, NextResponse } from 'next/server';
import { laravelDecideRegistration, laravelErrorResponse } from './laravel-api';
import {
  describeInviteOutcome, inviteRegistration, parseInviteInput, pendingRegistrationUsername, requireInviter, requireRegistrationReviewer,
} from './laravel-registrations';
import { readJsonBody } from './read-json-body';

const headers = { 'Cache-Control': 'private, no-store' };

/**
 * Shared handler for POST /api/admin/laravel-registrations/{id}/approve and /reject (L5a). Administrators only; the
 * reviewer identity comes from the session. Laravel decides (locked, idempotent); its result is passed on safely.
 *
 * Approve with { send_access: true, max_devices?, invitation_message? } = "Approve & send access": Laravel approves
 * WITHOUT its own "approved" email, then the one AIPTConnect access email (approval + login email + set-password link)
 * is sent with the same inviteRegistration() as Invitations -> Invite. If sending fails the approval stands and the
 * answer says so (`access`); the administrator retries from Invitations.
 */
export async function handleRegistrationDecision(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
  action: 'approve' | 'reject',
) {
  const label = `POST /api/admin/laravel-registrations/[id]/${action}`;
  try {
    const reviewer = await requireRegistrationReviewer();
    const { id } = await context.params;
    if (!/^\d{1,12}$/.test(id) || Number(id) < 1) {
      return NextResponse.json({ error: 'Registration not found.' }, { status: 404, headers });
    }

    const body = await readJsonBody(request, 8_192);
    if (body.tooLarge) return NextResponse.json({ error: 'Request body is too large.' }, { status: 413, headers });
    const input = (body.value && typeof body.value === 'object' && !Array.isArray(body.value) ? body.value : {}) as Record<string, unknown>;

    let reason: string | undefined;
    if (action === 'reject') {
      reason = typeof input.reason === 'string' ? input.reason.trim() : '';
      if (reason.length < 5) {
        const error = 'Please enter the reason for the rejection (at least 5 characters).';
        return NextResponse.json({ code: 'validation_error', error, fields: { reason: error } }, { status: 422, headers });
      }
      if (reason.length > 1000) {
        const error = 'The reason must be at most 1000 characters.';
        return NextResponse.json({ code: 'validation_error', error, fields: { reason: error } }, { status: 422, headers });
      }
    }

    // "Approve & send access": checked BEFORE Laravel is asked, so a bad request changes nothing.
    const sendAccess = action === 'approve' && input.send_access === true;
    const caller = sendAccess ? await requireInviter() : null;
    const options = sendAccess ? parseInviteInput(input) : null;
    if (options && 'error' in options) return NextResponse.json({ error: options.error }, { status: 400, headers });
    // The client's login username, read while the registration is still pending (after approval Laravel no longer lists it).
    if (options) options.username = await pendingRegistrationUsername(Number(id), typeof input.reference === 'string' ? input.reference : '');

    const result = await laravelDecideRegistration(Number(id), action, { reviewer, reason, notifyApplicant: !sendAccess });
    if (result.kind === 'refused') {
      const fields = Object.fromEntries(Object.entries(result.errors).map(([field, messages]) => [field, messages[0]]));
      return NextResponse.json({ error: result.message, ...(Object.keys(fields).length ? { fields } : {}) }, { status: result.status, headers });
    }
    if (result.kind !== 'ok') return NextResponse.json({ error: result.message }, { status: 502, headers });

    const decision = { ok: true, outcome: result.outcome, message: result.message, registration: result.registration };
    if (!caller || !options || 'error' in options) return NextResponse.json(decision, { headers });

    // Approved (or already approved): send the one access email. Its own failure never undoes the approval.
    let access: { status: number; body: Record<string, unknown> };
    try {
      access = describeInviteOutcome(await inviteRegistration(Number(id), caller, options));
    } catch (cause) {
      const { error } = laravelErrorResponse(cause, `${label} (send access)`);
      access = { status: 502, body: { error: error || 'The access email could not be sent. Use Retry in Invitations.' } };
    }
    return NextResponse.json({ ...decision, access: { sent: access.status === 200, ...access.body } }, { headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, label);
    return NextResponse.json({ error: status === 500 ? 'Unable to update the registration. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

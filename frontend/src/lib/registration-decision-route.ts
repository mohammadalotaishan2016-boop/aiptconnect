import { NextRequest, NextResponse } from 'next/server';
import { laravelDecideRegistration, laravelErrorResponse } from './laravel-api';
import { requireRegistrationReviewer } from './laravel-registrations';
import { readJsonBody } from './read-json-body';

const headers = { 'Cache-Control': 'private, no-store' };

/**
 * Shared handler for POST /api/admin/laravel-registrations/{id}/approve and /reject (L5a). Administrators only; the
 * reviewer identity comes from the session. Laravel decides (locked, idempotent); its result is passed on safely.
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

    let reason: string | undefined;
    if (action === 'reject') {
      const body = await readJsonBody(request, 8_192);
      if (body.tooLarge) return NextResponse.json({ error: 'Request body is too large.' }, { status: 413, headers });
      const input = (body.value && typeof body.value === 'object' && !Array.isArray(body.value) ? body.value : {}) as Record<string, unknown>;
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

    const result = await laravelDecideRegistration(Number(id), action, { reviewer, reason });
    if (result.kind === 'ok') {
      return NextResponse.json({ ok: true, outcome: result.outcome, message: result.message, registration: result.registration }, { headers });
    }
    if (result.kind === 'refused') {
      const fields = Object.fromEntries(Object.entries(result.errors).map(([field, messages]) => [field, messages[0]]));
      return NextResponse.json({ error: result.message, ...(Object.keys(fields).length ? { fields } : {}) }, { status: result.status, headers });
    }
    return NextResponse.json({ error: result.message }, { status: 502, headers });
  } catch (cause) {
    const { error, status, code } = laravelErrorResponse(cause, label);
    return NextResponse.json({ error: status === 500 ? 'Unable to update the registration. Please try again.' : error, ...(code ? { code } : {}) }, { status, headers });
  }
}

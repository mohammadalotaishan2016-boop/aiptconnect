import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { createAdminClient } from '../../../../src/lib/supabase/server';
import { readJsonBody } from '../../../../src/lib/read-json-body';

/** Largest accepted request body (bytes actually received, not only the Content-Length header). */
const MAX_BODY_BYTES = 4096;

const ROUTE = '/api/auth/existing-client-register';

/** A text field; a missing or non-text value gets `missing` instead of Zod's technical message. */
const text = (missing: string) => z.string({ message: missing }).trim();

/** Same fields and limits as the register page's Existing Client tab. No password (task REG). */
const schema = z.object({
  claimId: text('Verify your invitation again before registering.').uuid('Verify your invitation again before registering.'),
  email: text('Enter a valid email address.').toLowerCase().max(255, 'Email must be at most 255 characters.').regex(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email address.'),
  fullName: text('Enter at least 2 characters.').min(2, 'Enter at least 2 characters.').max(255, 'Must be at most 255 characters.'),
  phone: text('Enter a valid phone number.').regex(/^\+[1-9]\d{6,14}$/, 'Enter a valid phone number.'),
  country: text('Select a country.').min(1, 'Select a country.').max(100, 'Country must be at most 100 characters.'),
  address: text('Enter your address.').min(1, 'Enter your address.').max(500, 'Address must be at most 500 characters.'),
});

const CLAIM_INVALID = 'Your verified invitation is missing or expired. Open the invitation link again.';
const ACCOUNT_EXISTS = 'An account with this email already exists. Please log in.';

/**
 * POST /api/auth/existing-client-register — Existing Client registration (company invitation claim, task REG).
 * Creates the Supabase account WITHOUT a password. The profile trigger checks and consumes the verified claim and
 * keeps the account `pending` (cannot log in). An administrator approves it on the Users page and then sends the
 * set-password invitation; the client creates the password on /invite. Replaces the browser `supabase.auth.signUp()`.
 */
export async function POST(req: NextRequest) {
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  const { limited, retryAfter } = strictLimiter.check(`register:${getClientIp(req)}`);
  if (limited) return rateLimitResponse(retryAfter);
  const body = await readJsonBody(req, MAX_BODY_BYTES);
  if (body.tooLarge) return NextResponse.json({ error: 'Request body is too large.' }, { status: 413 });

  const raw = body.value && typeof body.value === 'object' && !Array.isArray(body.value) ? body.value : {};
  const parsed = schema.safeParse(raw);
  if (!parsed.success) {
    const fields: Record<string, string> = {};
    for (const issue of parsed.error.issues) {
      const key = String(issue.path[0] === 'phone' ? 'localPhone' : issue.path[0]);
      fields[key] ??= issue.message;
    }
    if (fields.claimId) return NextResponse.json({ code: 'claim_invalid', error: CLAIM_INVALID }, { status: 409 });
    return NextResponse.json({ code: 'validation_error', error: 'Please check the highlighted fields.', fields }, { status: 422 });
  }
  const input = parsed.data;

  try {
    const admin = createAdminClient();
    // The claim must belong to this email and still be open; the company name comes from it, never from the browser.
    const { data: claim, error: claimError } = await admin
      .from('client_registration_claims')
      .select('id,email,expires_at,consumed_at,client:clients(company_name)')
      .eq('id', input.claimId)
      .eq('email', input.email)
      .maybeSingle();
    if (claimError) throw claimError;
    if (!claim || claim.consumed_at || new Date(claim.expires_at) <= new Date()) {
      return NextResponse.json({ code: 'claim_invalid', error: CLAIM_INVALID }, { status: 409 });
    }

    const existing = await admin.rpc('find_auth_user_id_by_email', { p_email: input.email });
    if (existing.error) throw existing.error;
    if (existing.data) return NextResponse.json({ code: 'account_exists', error: ACCOUNT_EXISTS }, { status: 409 });

    const client = Array.isArray(claim.client) ? claim.client[0] : claim.client;
    // No password: the account cannot log in until the client accepts the set-password invitation.
    // Supabase Auth still stores a random hash, so app_metadata (service role only; users cannot edit it) marks the
    // account; invite-user accept clears the flag when the client sets the password.
    // email_confirm: the address was proven by the company invitation code sent to it.
    const { error: createError } = await admin.auth.admin.createUser({
      email: input.email,
      email_confirm: true,
      app_metadata: { password_setup_required: true },
      user_metadata: {
        full_name: input.fullName,
        company_name: client?.company_name ?? '',
        phone: input.phone,
        country: input.country,
        address: input.address,
        registration_type: 'existing_company',
        registration_claim_id: claim.id,
      },
    });
    if (createError) {
      const code = (createError as { code?: string }).code;
      if (code === 'email_exists' || code === 'user_already_exists') {
        return NextResponse.json({ code: 'account_exists', error: ACCOUNT_EXISTS }, { status: 409 });
      }
      // The profile trigger refuses a claim that was used, revoked or expired in the meantime.
      log.warn('existing_client_register_refused', { code: code ?? 'unknown' });
      return NextResponse.json({ code: 'claim_invalid', error: CLAIM_INVALID }, { status: 409 });
    }

    log.info('existing_client_register_success');
    return NextResponse.json({ ok: true }, { status: 201 });
  } catch (cause) {
    log.error('existing_client_register_failed', { error: cause instanceof Error ? cause.message : 'unknown' });
    return NextResponse.json(
      { code: 'unavailable', error: 'Registration is temporarily unavailable. Please try again later.' },
      { status: 503 },
    );
  }
}

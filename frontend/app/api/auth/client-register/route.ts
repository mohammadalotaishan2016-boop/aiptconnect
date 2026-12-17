import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientRegister } from '../../../../src/lib/laravel-api';
import { PORTAL_USERNAME, PORTAL_USERNAME_HINT } from '../../../../src/lib/auth/portal-username';

const ROUTE = '/api/auth/client-register';

/** Same limits as Laravel ExternalDataController::clientRegister (Laravel still validates everything). */
const schema = z.object({
  username: z.string().trim().regex(PORTAL_USERNAME, PORTAL_USERNAME_HINT),
  email: z.string().trim().toLowerCase().max(255).regex(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email address.'),
  password: z.string().min(8, 'Password must be at least 8 characters.').max(255),
  fullName: z.string().trim().min(2, 'Full name must be at least 2 characters.').max(255),
  companyName: z.string().trim().min(1, 'Company name is required.').max(255),
  phone: z.string().trim().regex(/^\+[1-9]\d{6,14}$/, 'Enter a valid phone number.'),
  country: z.string().trim().min(1, 'Select a country.').max(100),
  address: z.string().trim().min(1, 'Enter your address.').max(500, 'Address must be at most 500 characters.'),
});

/** Laravel field -> register form field (so errors show under the right input). */
const FORM_FIELD: Record<string, string> = {
  username: 'username', email: 'email', password: 'password', contact_person: 'fullName',
  company_name: 'companyName', phone: 'localPhone', country: 'country', address: 'address',
};

/**
 * POST /api/auth/client-register — new-client registration, saved by Laravel (POST /client/register).
 * The Laravel account starts inactive until AIPT staff approve it. No Supabase account is created here.
 */
export async function POST(req: NextRequest) {
  const log = createLogger({ requestId: getRequestId(req), route: ROUTE });
  const { limited, retryAfter } = strictLimiter.check(`register:${getClientIp(req)}`);
  if (limited) return rateLimitResponse(retryAfter);
  if (Number(req.headers.get('content-length') ?? 0) > 8192) {
    return NextResponse.json({ error: 'Request body is too large.' }, { status: 413 });
  }

  const parsed = schema.safeParse(await req.json().catch(() => ({})));
  if (!parsed.success) {
    const fields: Record<string, string> = {};
    for (const issue of parsed.error.issues) {
      const key = String(issue.path[0] === 'phone' ? 'localPhone' : issue.path[0]);
      fields[key] ??= issue.message;
    }
    return NextResponse.json({ code: 'validation_error', error: 'Please check the highlighted fields.', fields }, { status: 422 });
  }
  const input = parsed.data;

  const result = await laravelClientRegister({
    username: input.username,
    email: input.email,
    password: input.password,
    password_confirmation: input.password,
    contact_person: input.fullName,
    company_name: input.companyName,
    phone: input.phone,
    country: input.country,
    address: input.address,
  });

  if (result.kind === 'ok') {
    log.info('client_register_success');
    return NextResponse.json({ ok: true, message: result.message }, { status: 201 });
  }
  if (result.kind === 'invalid') {
    const fields: Record<string, string> = {};
    for (const [field, messages] of Object.entries(result.errors)) fields[FORM_FIELD[field] ?? field] ??= messages[0];
    log.warn('client_register_invalid', { fields: Object.keys(fields) });
    return NextResponse.json({ code: 'validation_error', error: 'Please check the highlighted fields.', fields }, { status: 422 });
  }
  if (result.kind === 'throttled') return rateLimitResponse(result.retryAfter);
  log.error('client_register_unavailable');
  return NextResponse.json(
    { code: 'laravel_unavailable', error: 'Registration is temporarily unavailable. Please try again later.' },
    { status: 503 },
  );
}

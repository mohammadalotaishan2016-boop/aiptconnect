import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientRegister } from '../../../../src/lib/laravel-api';
import { PORTAL_USERNAME, PORTAL_USERNAME_HINT } from '../../../../src/lib/auth/portal-username';
import { isStrongPassword, PASSWORD_RULES_MESSAGE } from '../../../../src/lib/auth/password-rules';

const ROUTE = '/api/auth/client-register';

/** Same fields and limits as Laravel ExternalDataController::clientRegister (`portal_clients`); Laravel still validates everything. */
const schema = z.object({
  username: z.string().trim().regex(PORTAL_USERNAME, PORTAL_USERNAME_HINT),
  email: z.string().trim().toLowerCase().max(255).regex(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email address.'),
  password: z.string().max(255).refine(isStrongPassword, PASSWORD_RULES_MESSAGE),
  confirmPassword: z.string(),
  contactPerson: z.string().trim().min(2, 'Contact person must be at least 2 characters.').max(255),
  companyName: z.string().trim().min(1, 'Company name is required.').max(255),
  phone: z.string().trim().regex(/^\+[1-9]\d{6,14}$/, 'Enter a valid phone number.'),
  country: z.string().trim().min(1, 'Select a country.').max(100),
  city: z.string().trim().max(100, 'City must be at most 100 characters.'),
  address: z.string().trim().min(1, 'Enter your address.').max(500, 'Address must be at most 500 characters.'),
  language: z.enum(['en', 'ar'], { message: 'Select a language.' }),
  applicantName: z.string().trim().min(1, 'Enter the applicant name.').max(500, 'Applicant name must be at most 500 characters.'),
  applicantAddress: z.string().trim().min(1, 'Enter the applicant address.').max(2000, 'Applicant address must be at most 2000 characters.'),
  representativeName: z.string().trim().min(1, 'Enter the legal representative name.').max(255),
  representativeTitle: z.string().trim().min(1, 'Enter the legal representative title.').max(255),
}).refine((value) => value.password === value.confirmPassword, { path: ['confirmPassword'], message: 'Passwords do not match.' });

/** Laravel field -> register form field (so errors show under the right input). */
const FORM_FIELD: Record<string, string> = {
  username: 'username', email: 'email', password: 'password', password_confirmation: 'confirmPassword',
  contact_person: 'contactPerson', company_name: 'companyName', phone: 'localPhone', country: 'country', city: 'city',
  address: 'address', language: 'language', applicant_name: 'applicantName', applicant_address: 'applicantAddress',
  representative_name: 'representativeName', representative_title: 'representativeTitle',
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
    password_confirmation: input.confirmPassword,
    contact_person: input.contactPerson,
    company_name: input.companyName,
    phone: input.phone,
    country: input.country,
    city: input.city,
    address: input.address,
    language: input.language,
    applicant_name: input.applicantName,
    applicant_address: input.applicantAddress,
    representative_name: input.representativeName,
    representative_title: input.representativeTitle,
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

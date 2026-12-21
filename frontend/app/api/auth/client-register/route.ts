import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { strictLimiter, getClientIp, rateLimitResponse } from '../../../../src/lib/rate-limit';
import { createLogger, getRequestId } from '../../../../src/lib/logger';
import { laravelClientRegister } from '../../../../src/lib/laravel-api';
import { PORTAL_USERNAME, PORTAL_USERNAME_HINT } from '../../../../src/lib/auth/portal-username';
import {
  isStrongPassword, PASSWORD_RULES_MESSAGE, passwordContainsPersonalInfo, PERSONAL_INFO_MESSAGE,
} from '../../../../src/lib/auth/password-rules';
import { readJsonBody } from '../../../../src/lib/read-json-body';

/** Largest accepted request body (bytes actually received, not only the Content-Length header). */
const MAX_BODY_BYTES = 8192;

const ROUTE = '/api/auth/client-register';

/** A text field; a missing or non-text value gets `missing` instead of Zod's technical message. */
const text = (missing: string) => z.string({ message: missing }).trim();

/** Same fields and limits as Laravel ExternalDataController::clientRegister (`portal_clients`); Laravel still validates everything. */
const schema = z.object({
  username: text('Choose a username.').regex(PORTAL_USERNAME, PORTAL_USERNAME_HINT),
  email: text('Enter a valid email address.').toLowerCase().max(255, 'Email must be at most 255 characters.').regex(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email address.'),
  password: z.string({ message: 'Create a password.' }).max(255, 'Password must be at most 255 characters.').refine(isStrongPassword, PASSWORD_RULES_MESSAGE),
  confirmPassword: z.string({ message: 'Re-enter your password.' }),
  contactPerson: text('Enter at least 2 characters.').min(2, 'Enter at least 2 characters.').max(255, 'Must be at most 255 characters.'),
  companyName: text('Company name is required.').min(1, 'Company name is required.').max(255, 'Company name must be at most 255 characters.'),
  phone: text('Enter a valid phone number.').regex(/^\+[1-9]\d{6,14}$/, 'Enter a valid phone number.'),
  country: text('Select a country.').min(1, 'Select a country.').max(100, 'Country must be at most 100 characters.'),
  // Optional: missing or null is saved as empty (Laravel stores NULL).
  city: z.preprocess((value) => value ?? '', text('City must be text.').max(100, 'City must be at most 100 characters.')),
  address: text('Enter your address.').min(1, 'Enter your address.').max(500, 'Address must be at most 500 characters.'),
  language: z.enum(['en', 'ar'], { message: 'Select a language.' }),
  applicantName: text('Enter the applicant name.').min(1, 'Enter the applicant name.').max(500, 'Applicant name must be at most 500 characters.'),
  applicantAddress: text('Enter the applicant address.').min(1, 'Enter the applicant address.').max(2000, 'Applicant address must be at most 2000 characters.'),
  representativeName: text('Enter the legal representative name.').min(1, 'Enter the legal representative name.').max(255, 'Must be at most 255 characters.'),
  representativeTitle: text('Enter the legal representative title.').min(1, 'Enter the legal representative title.').max(255, 'Must be at most 255 characters.'),
});

/**
 * Cross-field password checks, run on the raw input even when other fields fail (Zod skips object-level refinements
 * while any field is invalid), so one response lists every problem.
 */
function passwordFieldErrors(raw: Record<string, unknown>): Record<string, string> {
  const errors: Record<string, string> = {};
  const { password, confirmPassword, contactPerson, email } = raw;
  if (typeof password !== 'string') return errors;
  if (typeof confirmPassword === 'string' && confirmPassword !== password) errors.confirmPassword = 'Passwords do not match.';
  if (passwordContainsPersonalInfo(password, typeof contactPerson === 'string' ? contactPerson : '', typeof email === 'string' ? email : '')) {
    errors.password = PERSONAL_INFO_MESSAGE;
  }
  return errors;
}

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
  const body = await readJsonBody(req, MAX_BODY_BYTES);
  if (body.tooLarge) {
    return NextResponse.json({ error: 'Request body is too large.' }, { status: 413 });
  }

  // A body that is not a JSON object (null, an array, a string) is treated as empty, so every field gets its own message.
  const raw: Record<string, unknown> = body.value && typeof body.value === 'object' && !Array.isArray(body.value)
    ? body.value as Record<string, unknown>
    : {};
  const parsed = schema.safeParse(raw);
  const fields: Record<string, string> = {};
  if (!parsed.success) {
    for (const issue of parsed.error.issues) {
      const key = String(issue.path[0] === 'phone' ? 'localPhone' : issue.path[0]);
      fields[key] ??= issue.message;
    }
  }
  for (const [key, message] of Object.entries(passwordFieldErrors(raw))) fields[key] ??= message;
  if (!parsed.success || Object.keys(fields).length) {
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

// Server-only: uses node:crypto and secret env vars. Never import from client components.
import { createHash, createSign, randomBytes } from 'node:crypto';
import { isIP } from 'node:net';
import { BoundedTtlCache } from './bounded-ttl-cache';

/** Error with a safe, user-facing message and an HTTP status for the route to return. */
export class LaravelApiError extends Error {
  constructor(message: string, public status: number) {
    super(message);
  }
}

/**
 * Rebuilds a PEM key however it was pasted (literal \n, real line breaks, spaces instead of line breaks,
 * surrounding quotes) into a standard PEM, so a hosting console's formatting cannot break signing.
 */
export function normalizePrivateKey(value: string | undefined): string {
  const raw = (value ?? '').replace(/\\n/g, '\n').trim().replace(/^"+|"+$/g, '').trim();
  const pem = raw.match(/-----BEGIN ([A-Z ]+)-----([\s\S]*?)-----END \1-----/);
  if (!pem) return raw;
  const body = pem[2].replace(/\s+/g, '').match(/.{1,64}/g)?.join('\n') ?? '';
  return `-----BEGIN ${pem[1]}-----\n${body}\n-----END ${pem[1]}-----\n`;
}

/**
 * Signature scheme the Laravel API verifies. 1 (default) = the existing Laravel `api.integration` middleware:
 * RSA-SHA256 over method, PATH ONLY, timestamp, nonce, body hash. 2 = path WITH query string plus the
 * `X-SIGNATURE-VERSION: 2` header; only for a Laravel that supports it (server env LARAVEL_SIGNATURE_VERSION=2).
 */
type SignatureVersion = 1 | 2;

type LaravelConfig = { baseUrl: URL; externalPath: string; apiKey: string; privateKey: string; signatureVersion: SignatureVersion };

/**
 * Reads and checks the Laravel connection settings (server env only). `externalPath` is LARAVEL_API_PATH
 * without a trailing slash, e.g. /api/external/clients. Throws a safe LaravelApiError when misconfigured.
 */
function laravelConfig(): LaravelConfig {
  const apiBase = process.env.LARAVEL_API_URL?.trim().replace(/\/+$/, '');
  const configuredPath = process.env.LARAVEL_API_PATH?.trim();
  const apiKey = process.env.LARAVEL_API_KEY?.trim();
  const privateKey = normalizePrivateKey(process.env.LARAVEL_API_PRIVATE_KEY);
  if (!apiBase || !configuredPath || !apiKey || !privateKey) {
    throw new LaravelApiError('External data is not configured yet.', 503);
  }

  // Production must use HTTPS. Plain HTTP is allowed only for the local Artisan server.
  const baseUrl = new URL(apiBase);
  const isLocalHttp = baseUrl.protocol === 'http:' && ['127.0.0.1', 'localhost'].includes(baseUrl.hostname);
  if (baseUrl.protocol !== 'https:' && !isLocalHttp) {
    console.error('laravel-api: LARAVEL_API_URL must be https (or http on 127.0.0.1/localhost).');
    throw new LaravelApiError('External data connection is misconfigured.', 503);
  }
  const signatureVersion: SignatureVersion = process.env.LARAVEL_SIGNATURE_VERSION?.trim() === '2' ? 2 : 1;
  return { baseUrl, externalPath: configuredPath.replace(/\/+$/, ''), apiKey, privateKey, signatureVersion };
}

/** Swaps the trailing /clients of LARAVEL_API_PATH for `suffix` (e.g. /data, /client/login); '' when it does not end in /clients. */
function externalEndpoint(externalPath: string, suffix: string): string {
  return externalPath.endsWith('/clients') ? `${externalPath.slice(0, -'/clients'.length)}${suffix}` : '';
}

/**
 * One signed request to the Laravel external API (X-API-KEY, X-TIMESTAMP, X-NONCE, RSA-SHA256 X-SIGNATURE over
 * method, path (plus query string in signature version 2, see SignatureVersion), timestamp, nonce and body hash).
 * Returns Laravel's status and parsed JSON (null when not JSON). Throws LaravelApiError(503) when Laravel cannot
 * be reached. `endUserIp` (the visitor's address) lets Laravel count wrong client passwords per address.
 * Never logs the body, headers or keys.
 */
async function laravelSignedRequest(
  config: LaravelConfig,
  method: 'GET' | 'POST' | 'PUT',
  url: URL,
  options: { body?: unknown; clientToken?: string; endUserIp?: string | null; timeoutMs?: number } = {},
): Promise<{ status: number; ok: boolean; body: unknown }> {
  const payload = options.body === undefined ? '' : JSON.stringify(options.body);
  const timestamp = Math.floor(Date.now() / 1000).toString();
  const nonce = randomBytes(16).toString('hex');
  const bodyHash = createHash('sha256').update(payload).digest('hex');
  const signer = createSign('RSA-SHA256');
  const signedPath = config.signatureVersion === 2 ? url.pathname + url.search : url.pathname;
  signer.update([method, signedPath, timestamp, nonce, bodyHash].join('\n'));
  signer.end();
  const signature = signer.sign(config.privateKey, 'base64');

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-API-KEY': config.apiKey,
    'X-TIMESTAMP': timestamp,
    'X-NONCE': nonce,
    'X-SIGNATURE': signature,
  };
  if (config.signatureVersion === 2) headers['X-SIGNATURE-VERSION'] = '2';
  if (payload) headers['Content-Type'] = 'application/json';
  if (options.clientToken) headers['X-CLIENT-TOKEN'] = options.clientToken;
  if (options.endUserIp && isIP(options.endUserIp)) headers['X-END-USER-IP'] = options.endUserIp;

  const upstream = await fetch(url, {
    method,
    headers,
    body: payload || undefined,
    cache: 'no-store',
    signal: AbortSignal.timeout(options.timeoutMs ?? 15000),
  }).catch(() => null);

  if (!upstream) {
    console.error(`laravel-api: Laravel API unreachable at ${config.baseUrl.origin}`);
    throw new LaravelApiError('Unable to reach the Laravel API. Please try again later.', 503);
  }
  const body = await upstream.json().catch(() => null);
  return { status: upstream.status, ok: upstream.ok, body };
}

function laravelMessage(body: unknown, fallback: string): string {
  return body && typeof body === 'object' && 'message' in body && typeof body.message === 'string' ? body.message : fallback;
}

/**
 * Signed GET to the Laravel external API (server-only).
 * `source = 'all'` calls LARAVEL_API_PATH (/api/external/clients); any other source calls
 * /api/external/data?source=X. Laravel 5xx details are logged server-side, never returned.
 */
export async function laravelGet(source: string): Promise<{ data: unknown } & Record<string, unknown>> {
  const config = laravelConfig();
  const endpointPath = source === 'all' ? config.externalPath : externalEndpoint(config.externalPath, '/data');
  if (!endpointPath) {
    throw new LaravelApiError('LARAVEL_API_PATH must end in /clients to support the selected data source.', 503);
  }

  const upstreamUrl = new URL(`${config.baseUrl.origin}${endpointPath}`);
  if (source !== 'all') upstreamUrl.searchParams.set('source', source);
  return signedGetJson(config, upstreamUrl, `source=${source}`);
}

/** Signed GET of one Laravel external endpoint; maps Laravel errors to safe LaravelApiErrors. `label` is for logs. */
async function signedGetJson(config: LaravelConfig, upstreamUrl: URL, label: string): Promise<{ data: unknown } & Record<string, unknown>> {
  const upstream = await laravelSignedRequest(config, 'GET', upstreamUrl);
  const body = upstream.body;

  if (!upstream.ok) {
    const message = laravelMessage(body, 'Laravel returned an error.');
    if (upstream.status >= 500) {
      // Laravel 5xx messages can contain raw SQL, host and database names. Log server-side only.
      console.error(`laravel-api: Laravel ${upstream.status} for ${label}:`, message);
      throw new LaravelApiError('This data section could not be loaded from Laravel. Please try again later.', 502);
    }
    if (upstream.status === 401 || upstream.status === 403) {
      // Laravel refused OUR server credentials (key, signature, timestamp, nonce), not the user's session.
      // Never pass 401/403 to the browser (it would look like a logged-out user). Log status, source and Laravel's
      // short message only: no headers, signature, key or response body.
      console.error(`laravel-api: Laravel refused the request (${upstream.status}) for ${label}:`, message.slice(0, 200));
      throw new LaravelApiError('The Laravel connection was refused. Please contact support.', 502);
    }
    throw new LaravelApiError(message, upstream.status);
  }
  if (!body || typeof body !== 'object' || !('data' in body)) {
    throw new LaravelApiError('Laravel returned an unexpected JSON response.', 502);
  }
  return body as { data: unknown } & Record<string, unknown>;
}

/** Source keys the connected Laravel offers (GET /api/external/sources), kept 5 min (one entry). */
const sourceKeys = new BoundedTtlCache<'all', Set<string>>(1, 10_000);

/** The data source keys Laravel offers (e.g. whether `portal_clients` exists). Throws LaravelApiError like laravelGet. */
export async function laravelSourceKeys(): Promise<Set<string>> {
  const cached = sourceKeys.get('all');
  if (cached) return cached;
  const config = laravelConfig();
  const endpointPath = externalEndpoint(config.externalPath, '/sources');
  if (!endpointPath) {
    throw new LaravelApiError('LARAVEL_API_PATH must end in /clients to support the selected data source.', 503);
  }
  const body = await signedGetJson(config, new URL(`${config.baseUrl.origin}${endpointPath}`), 'sources');
  const list = Array.isArray(body.data) ? body.data : [];
  const keys = new Set(list.map((item) => String((item as { key?: unknown })?.key ?? '')).filter(Boolean));
  sourceKeys.set('all', keys, 5 * 60_000, Math.max(1, keys.size));
  return keys;
}

/** Rows of Laravel sources read for many clients (filtered per client on the server), kept 60 s; weight = rows. */
const sharedSourceRows = new BoundedTtlCache<string, unknown[]>(8, 500_000);
const sharedSourceLoads = new Map<string, Promise<unknown[]>>();

/**
 * All rows of one Laravel source (GET /data?source=…), shared by every request for 60 s, with at most one Laravel
 * call per source at a time. Server-only: callers must filter the rows to what the caller may see.
 * Throws LaravelApiError like laravelGet.
 */
export async function laravelSourceRows(source: string): Promise<unknown[]> {
  const cached = sharedSourceRows.get(source);
  if (cached) return cached;
  let load = sharedSourceLoads.get(source);
  if (!load) {
    load = laravelGet(source)
      .then((body) => {
        const rows = Array.isArray(body.data) ? body.data : [];
        sharedSourceRows.set(source, rows, 60_000, Math.max(1, rows.length));
        return rows;
      })
      .finally(() => sharedSourceLoads.delete(source));
    sharedSourceLoads.set(source, load);
  }
  return load;
}

/** Lowercase usernames of all Laravel client portal accounts, kept 60 s (one entry; weight = number of names). */
const portalUsernames = new BoundedTtlCache<'all', Set<string>>(1, 1_000_000);

/**
 * True when a Laravel client portal account already uses this username (case-insensitive). Used so a staff
 * username (profiles.username) never equals a client username. `fresh` skips the 60 s cache (when saving).
 * Throws LaravelApiError when Laravel cannot answer.
 */
export async function laravelPortalUsernameTaken(username: string, { fresh = false } = {}): Promise<boolean> {
  let names = fresh ? undefined : portalUsernames.get('all');
  if (!names) {
    const body = await laravelGet('portal_clients');
    const raw = body.data as unknown;
    const rows = Array.isArray(raw) ? raw : raw && typeof raw === 'object' && Array.isArray((raw as { data?: unknown }).data) ? (raw as { data: unknown[] }).data : [];
    names = new Set(rows.map((row) => String((row as { username?: unknown })?.username ?? '').trim().toLowerCase()).filter(Boolean));
    portalUsernames.set('all', names, 60_000, Math.max(1, names.size));
  }
  return names.has(username.trim().toLowerCase());
}

/*
 * Laravel portal-client login (POST /api/external/client/login, /client/me, /client/logout).
 * Laravel stays the source of truth for client passwords; these helpers never log passwords or client tokens.
 * Laravel answers 401/403 both for refused integration credentials and for the client's own login, so the
 * exact client-login messages from ExternalDataController::clientLogin are matched to tell them apart.
 */
const CLIENT_INVALID_MESSAGE = 'Invalid login or password.';
const CLIENT_INACTIVE_PREFIX = 'This account is not active';
/** ExternalDataController::resolvePortalClient failure (token missing, expired, revoked, or client inactive). */
const CLIENT_SESSION_MISSING_PREFIX = 'Client session is missing or expired';

export type LaravelClientLoginResult =
  /** `email` is the portal client's email from Laravel (lowercased), so a username login maps to one account. */
  | { kind: 'ok'; token: string; expiresAt: Date; email: string }
  | { kind: 'invalid' }
  | { kind: 'inactive' }
  | { kind: 'throttled'; retryAfter: number }
  | { kind: 'unavailable' };

function clientEndpoint(config: LaravelConfig, suffix: string): URL | null {
  const path = externalEndpoint(config.externalPath, suffix);
  return path ? new URL(`${config.baseUrl.origin}${path}`) : null;
}

/**
 * Checks a client's login (email OR username; Laravel decides which) + password with Laravel.
 * 'unavailable' means Laravel could not decide (not configured, down, refused us).
 */
export async function laravelClientLogin(login: string, password: string, endUserIp?: string | null): Promise<LaravelClientLoginResult> {
  try {
    const config = laravelConfig();
    const url = clientEndpoint(config, '/client/login');
    if (!url) return { kind: 'unavailable' };
    const { status, body } = await laravelSignedRequest(config, 'POST', url, { body: { login, password }, endUserIp });
    const message = laravelMessage(body, '');

    if (status === 200) {
      const data = body && typeof body === 'object' && 'data' in body ? (body.data as Record<string, unknown> | null) : null;
      const token = typeof data?.token === 'string' ? data.token : '';
      const expiresAt = new Date(typeof data?.expires_at === 'string' ? data.expires_at : '');
      const profile = data?.profile && typeof data.profile === 'object' ? (data.profile as { email?: unknown }) : null;
      const email = typeof profile?.email === 'string' ? profile.email.trim().toLowerCase() : '';
      if (!token || Number.isNaN(expiresAt.getTime()) || !email) {
        console.error('laravel-api: client login returned an unexpected response shape.');
        if (token) await laravelClientLogout(token);
        return { kind: 'unavailable' };
      }
      return { kind: 'ok', token, expiresAt, email };
    }
    if (status === 401 && message === CLIENT_INVALID_MESSAGE) return { kind: 'invalid' };
    if (status === 403 && message.startsWith(CLIENT_INACTIVE_PREFIX)) return { kind: 'inactive' };
    if (status === 429) {
      const meta = body && typeof body === 'object' && 'meta' in body ? (body.meta as { retry_after?: unknown } | null) : null;
      return { kind: 'throttled', retryAfter: Number(meta?.retry_after) || 60 };
    }
    console.error(`laravel-api: client login not decided by Laravel (${status}):`, message.slice(0, 200));
    return { kind: 'unavailable' };
  } catch (cause) {
    if (!(cause instanceof LaravelApiError)) console.error('laravel-api: client login error:', cause instanceof Error ? cause.message : cause);
    return { kind: 'unavailable' };
  }
}

/**
 * Everything Laravel lets the logged-in client see (GET client/me): `profile` plus that client's own `trademarks`,
 * `patents`, `litigation_cases`, `accounting_statements` and `updates`. Laravel picks the client from the token alone
 * (never from an id we send), so this is the only source for per-client records.
 * Null when the token is missing, expired or revoked.
 */
export async function laravelClientMePayload(token: string): Promise<LaravelClientPayload | null> {
  const config = laravelConfig();
  const url = clientEndpoint(config, '/client/me');
  if (!url) throw new LaravelApiError('LARAVEL_API_PATH must end in /clients to support client login.', 503);
  const { status, body } = await laravelSignedRequest(config, 'GET', url, { clientToken: token });
  // Only Laravel's own "client token invalid" answer means revoked/expired. Any other 401 (refused API key,
  // signature, clock skew, nonce) is our integration's problem and must never end a client's session.
  if (status === 401 && laravelMessage(body, '').startsWith(CLIENT_SESSION_MISSING_PREFIX)) return null;
  const data = status === 200 && body && typeof body === 'object' && 'data' in body
    ? (body.data as Record<string, unknown> | null)
    : null;
  if (!data || !data.profile || typeof data.profile !== 'object') {
    console.error(`laravel-api: client profile failed (${status}).`);
    throw new LaravelApiError('Your profile could not be loaded. Please try again later.', 502);
  }
  return data as LaravelClientPayload;
}

export type LaravelClientPayload = { profile: Record<string, unknown> } & Record<string, unknown>;

/** The logged-in client's own Laravel profile, or null when the token is missing, expired or revoked. */
export async function laravelClientMe(token: string): Promise<Record<string, unknown> | null> {
  return (await laravelClientMePayload(token))?.profile ?? null;
}

/** Revokes the client's Laravel token. Best effort: never throws. */
export async function laravelClientLogout(token: string): Promise<void> {
  try {
    const config = laravelConfig();
    const url = clientEndpoint(config, '/client/logout');
    if (url) await laravelSignedRequest(config, 'POST', url, { clientToken: token });
  } catch {
    // Token expires on its own in Laravel after its TTL.
  }
}

/** Result of a Laravel client form endpoint (register, forgot password, reset password). */
export type LaravelClientFormResult =
  | { kind: 'ok'; message: string }
  | { kind: 'invalid'; message: string; errors: Record<string, string[]> }
  | { kind: 'throttled'; retryAfter: number; message: string }
  | { kind: 'unavailable' };

/**
 * Signed POST to a public Laravel client endpoint (no client token). Laravel's own validation decides (422 with
 * field errors). Never logs the body (it holds passwords and reset codes).
 */
async function laravelClientForm(
  suffix: string, payload: Record<string, unknown>, endUserIp?: string | null, timeoutMs?: number,
): Promise<LaravelClientFormResult> {
  try {
    const config = laravelConfig();
    const url = clientEndpoint(config, suffix);
    if (!url) return { kind: 'unavailable' };
    const { status, body } = await laravelSignedRequest(config, 'POST', url, { body: payload, endUserIp, timeoutMs });
    const message = laravelMessage(body, '');
    if (status === 200 || status === 201) return { kind: 'ok', message };
    if (status === 422) {
      const raw = body && typeof body === 'object' && 'errors' in body ? (body.errors as Record<string, unknown> | null) : null;
      const errors: Record<string, string[]> = {};
      for (const [field, value] of Object.entries(raw ?? {})) {
        const list = (Array.isArray(value) ? value : [value]).filter((item): item is string => typeof item === 'string');
        if (list.length) errors[field] = list;
      }
      return { kind: 'invalid', message: message || 'The given data was invalid.', errors };
    }
    if (status === 429) {
      const meta = body && typeof body === 'object' && 'meta' in body ? (body.meta as { retry_after?: unknown } | null) : null;
      return { kind: 'throttled', retryAfter: Number(meta?.retry_after) || 60, message: message || 'Too many requests. Please try again later.' };
    }
    console.error(`laravel-api: client ${suffix} not decided by Laravel (${status}):`, message.slice(0, 200));
    return { kind: 'unavailable' };
  } catch (cause) {
    if (!(cause instanceof LaravelApiError)) console.error(`laravel-api: client ${suffix} error:`, cause instanceof Error ? cause.message : cause);
    return { kind: 'unavailable' };
  }
}

/**
 * POST /client/register: saves a PENDING registration request in Laravel (L5a). No portal client exists until a
 * Laravel administrator approves it; then an AIPTConnect administrator sends the Supabase invitation.
 */
export function laravelClientRegister(input: {
  username: string; email: string; password: string; password_confirmation: string; contact_person: string;
  company_name: string; phone: string; country: string; city: string; address: string; language: 'en' | 'ar';
  applicant_name: string; applicant_address: string; representative_name: string; representative_title: string;
}) {
  // Laravel emails the administrators before it answers (about 10 s over SES SMTP), so registration waits longer
  // than other calls; 25 s stays inside the hosting request limit (AWS Amplify, about 30 s).
  return laravelClientForm('/client/register', input, undefined, 25_000);
}

/** POST /client/password/forgot: Laravel emails a reset link + code; same answer whether or not the account exists. */
export function laravelClientForgotPassword(email: string) {
  return laravelClientForm('/client/password/forgot', { email });
}

/**
 * POST /client/password/reset with the emailed code; ends the client's Laravel sessions on success.
 * `endUserIp`: the login lock for this address is cleared too.
 */
export function laravelClientResetPassword(input: { email: string; token: string; password: string; password_confirmation: string }, endUserIp?: string | null) {
  return laravelClientForm('/client/password/reset', input, endUserIp);
}

// ─── L5a: approved Laravel registrations waiting for the Supabase invitation ─────────────────────────────────────

export type LaravelInvitationStatus = 'awaiting' | 'sent' | 'failed' | 'account_exists' | 'accepted';
export type LaravelReportedInvitationStatus = Exclude<LaravelInvitationStatus, 'awaiting'>;

export type LaravelApprovedRegistration = {
  id: number;
  reference: string;
  email: string;
  company_name: string;
  contact_person: string;
  country: string | null;
  city: string | null;
  approved_at: string | null;
  invitation_status: LaravelInvitationStatus;
  invitation_error: string | null;
  invitation_attempts: number;
  invitation_updated_at: string | null;
  supabase_invitation_id: string | null;
};

const INVITATION_STATUSES: readonly LaravelInvitationStatus[] = ['awaiting', 'sent', 'failed', 'account_exists', 'accepted'];

function text(value: unknown): string | null {
  return typeof value === 'string' && value.trim() ? value : null;
}

/** Keeps only well-formed rows; never trusts the shape of Laravel's JSON. */
function toApprovedRegistration(row: unknown): LaravelApprovedRegistration | null {
  if (!row || typeof row !== 'object') return null;
  const r = row as Record<string, unknown>;
  const status = INVITATION_STATUSES.find(value => value === r.invitation_status);
  if (typeof r.id !== 'number' || !Number.isInteger(r.id) || typeof r.email !== 'string' || !status) return null;
  return {
    id: r.id,
    reference: text(r.reference) ?? `#${r.id}`,
    email: r.email.trim().toLowerCase(),
    company_name: text(r.company_name) ?? '',
    contact_person: text(r.contact_person) ?? '',
    country: text(r.country),
    city: text(r.city),
    approved_at: text(r.approved_at),
    invitation_status: status,
    invitation_error: text(r.invitation_error),
    invitation_attempts: typeof r.invitation_attempts === 'number' ? r.invitation_attempts : 0,
    invitation_updated_at: text(r.invitation_updated_at),
    supabase_invitation_id: text(r.supabase_invitation_id),
  };
}

function registrationsEndpoint(config: LaravelConfig, suffix: string): URL {
  const url = clientEndpoint(config, suffix);
  if (!url) throw new LaravelApiError('LARAVEL_API_PATH must end in /clients to support client registrations.', 503);
  return url;
}

/** GET /client/registrations/approved: approved registrations with the given invitation statuses (paginated). */
export async function laravelApprovedRegistrations(options: {
  statuses: readonly LaravelInvitationStatus[]; page?: number; perPage?: number; id?: number;
}): Promise<{ rows: LaravelApprovedRegistration[]; total: number; page: number; lastPage: number }> {
  const config = laravelConfig();
  const url = registrationsEndpoint(config, '/client/registrations/approved');
  url.searchParams.set('invitation_status', options.statuses.join(','));
  url.searchParams.set('per_page', String(options.perPage ?? 25));
  url.searchParams.set('page', String(options.page ?? 1));
  if (options.id) url.searchParams.set('id', String(options.id));

  const body = await signedGetJson(config, url, 'client/registrations/approved');
  const rows = (Array.isArray(body.data) ? body.data : []).map(toApprovedRegistration).filter(row => row !== null);
  const meta = (body.meta && typeof body.meta === 'object' ? body.meta : {}) as Record<string, unknown>;
  const number = (value: unknown, fallback: number) => (typeof value === 'number' && Number.isFinite(value) ? value : fallback);
  return {
    rows,
    total: number(meta.total, rows.length),
    page: number(meta.current_page, options.page ?? 1),
    lastPage: number(meta.last_page, 1),
  };
}

/**
 * PUT /client/registrations/{id}/invitation: tells Laravel the Supabase invitation result. Never throws: returns
 * false when Laravel could not be updated (the next list load reconciles "sent" and "accepted").
 */
export async function laravelReportRegistrationInvitation(
  id: number,
  report: { status: LaravelReportedInvitationStatus; supabase_invitation_id?: string | null; error?: string | null },
): Promise<boolean> {
  try {
    const config = laravelConfig();
    const url = registrationsEndpoint(config, `/client/registrations/${id}/invitation`);
    const body: Record<string, unknown> = { status: report.status };
    if (report.supabase_invitation_id) body.supabase_invitation_id = report.supabase_invitation_id;
    if (report.error) body.error = report.error.slice(0, 500);
    const { ok, status, body: response } = await laravelSignedRequest(config, 'PUT', url, { body });
    if (!ok) console.error(`laravel-api: invitation report for registration ${id} refused (${status}):`, laravelMessage(response, '').slice(0, 200));
    return ok;
  } catch (cause) {
    console.error(`laravel-api: invitation report for registration ${id} failed:`, cause instanceof Error ? cause.message : cause);
    return false;
  }
}

// ─── L5a: AIPTConnect administrators review pending Laravel registrations (/users -> Need approval) ─────────────

export type LaravelPendingRegistration = {
  id: number;
  reference: string;
  username: string;
  email: string;
  contact_person: string;
  company_name: string;
  phone: string | null;
  country: string | null;
  city: string | null;
  address: string | null;
  language: string | null;
  applicant_name: string | null;
  applicant_address: string | null;
  representative_name: string | null;
  representative_title: string | null;
  submitted_at: string | null;
};

function toPendingRegistration(row: unknown): LaravelPendingRegistration | null {
  if (!row || typeof row !== 'object') return null;
  const r = row as Record<string, unknown>;
  if (typeof r.id !== 'number' || !Number.isInteger(r.id) || typeof r.email !== 'string' || r.status !== 'pending') return null;
  return {
    id: r.id,
    reference: text(r.reference) ?? `#${r.id}`,
    username: text(r.username) ?? '',
    email: r.email.trim().toLowerCase(),
    contact_person: text(r.contact_person) ?? '',
    company_name: text(r.company_name) ?? '',
    phone: text(r.phone),
    country: text(r.country),
    city: text(r.city),
    address: text(r.address),
    language: text(r.language),
    applicant_name: text(r.applicant_name),
    applicant_address: text(r.applicant_address),
    representative_name: text(r.representative_name),
    representative_title: text(r.representative_title),
    submitted_at: text(r.submitted_at),
  };
}

/** GET /client/registrations/pending: registrations waiting for approval, every submitted field except the password. */
export async function laravelPendingRegistrations(options: { page?: number; q?: string; country?: string; perPage?: number } = {}) {
  const config = laravelConfig();
  const url = registrationsEndpoint(config, '/client/registrations/pending');
  url.searchParams.set('per_page', String(options.perPage ?? 25));
  url.searchParams.set('page', String(options.page ?? 1));
  if (options.q) url.searchParams.set('q', options.q.slice(0, 100));
  if (options.country) url.searchParams.set('country', options.country.slice(0, 100));

  const body = await signedGetJson(config, url, 'client/registrations/pending');
  const rows = (Array.isArray(body.data) ? body.data : []).map(toPendingRegistration).filter(row => row !== null);
  const meta = (body.meta && typeof body.meta === 'object' ? body.meta : {}) as Record<string, unknown>;
  const number = (value: unknown, fallback: number) => (typeof value === 'number' && Number.isFinite(value) ? value : fallback);
  return {
    rows,
    total: number(meta.total, rows.length),
    page: number(meta.current_page, options.page ?? 1),
    lastPage: number(meta.last_page, 1),
  };
}

/** The signed-in AIPTConnect administrator, recorded in Laravel's registration audit history. */
export type LaravelReviewer = { id: string; name: string; email: string };

export type LaravelDecisionResult =
  | {
    kind: 'ok';
    outcome: 'approved' | 'already_approved' | 'rejected' | 'already_rejected';
    message: string;
    registration: { id: number; reference: string; email: string; company_name: string; portal_client_id: number | null };
  }
  | { kind: 'refused'; status: 404 | 409 | 422; message: string; errors: Record<string, string[]> }
  | { kind: 'failed'; message: string };

const DECISION_FAILED = {
  approve: 'The client account could not be created. The registration is still pending. Please try again.',
  reject: 'The registration could not be rejected. Nothing was changed. Please try again.',
} as const;

/**
 * POST /client/registrations/{id}/approve|reject. Laravel runs the same locked, idempotent service as its admin page:
 * approve creates exactly one portal client (a repeat returns "already_approved"); a failure leaves it pending.
 * Never throws. Laravel 5xx details are logged, never returned.
 */
export async function laravelDecideRegistration(
  id: number,
  action: 'approve' | 'reject',
  input: { reviewer: LaravelReviewer; reason?: string; notifyApplicant?: boolean },
): Promise<LaravelDecisionResult> {
  try {
    const config = laravelConfig();
    const url = registrationsEndpoint(config, `/client/registrations/${id}/${action}`);
    const payload: Record<string, unknown> = { reviewer: input.reviewer };
    if (action === 'reject') payload.reason = input.reason ?? '';
    // "Approve & send access": AIPTConnect sends the one access email, so Laravel skips its "approved" email.
    if (action === 'approve' && input.notifyApplicant === false) payload.notify_applicant = false;
    const { status, body } = await laravelSignedRequest(config, 'POST', url, { body: payload });
    const message = laravelMessage(body, '');

    if (status === 200) {
      const data = (body && typeof body === 'object' && 'data' in body ? body.data : null) as Record<string, unknown> | null;
      const reg = (data?.registration ?? {}) as Record<string, unknown>;
      const outcome = data?.outcome;
      if ((outcome === 'approved' || outcome === 'already_approved' || outcome === 'rejected' || outcome === 'already_rejected')
        && typeof reg.id === 'number') {
        return {
          kind: 'ok',
          outcome,
          message,
          registration: {
            id: reg.id,
            reference: text(reg.reference) ?? `#${reg.id}`,
            email: typeof reg.email === 'string' ? reg.email : '',
            company_name: text(reg.company_name) ?? '',
            portal_client_id: typeof reg.portal_client_id === 'number' ? reg.portal_client_id : null,
          },
        };
      }
      console.error(`laravel-api: unexpected ${action} response for registration ${id}`);
      return { kind: 'failed', message: DECISION_FAILED[action] };
    }
    if (status === 404 || status === 409 || status === 422) {
      const raw = body && typeof body === 'object' && 'errors' in body ? (body.errors as Record<string, unknown> | null) : null;
      const errors: Record<string, string[]> = {};
      for (const [field, value] of Object.entries(raw ?? {})) {
        const list = (Array.isArray(value) ? value : [value]).filter((item): item is string => typeof item === 'string');
        if (list.length) errors[field] = list;
      }
      const fallback = status === 404 ? 'This registration no longer exists.' : 'The registration could not be updated.';
      return { kind: 'refused', status, message: (status === 422 ? Object.values(errors)[0]?.[0] : null) ?? (message || fallback), errors };
    }
    console.error(`laravel-api: ${action} registration ${id} not decided by Laravel (${status}):`, message.slice(0, 200));
    return { kind: 'failed', message: DECISION_FAILED[action] };
  } catch (cause) {
    console.error(`laravel-api: ${action} registration ${id} failed:`, cause instanceof Error ? cause.message : cause);
    return { kind: 'failed', message: cause instanceof LaravelApiError && cause.status === 503 ? cause.message : DECISION_FAILED[action] };
  }
}

/** Maps any thrown error to a safe JSON status + message (auth 401/403 with their `code`, Laravel errors, else 500). */
export function laravelErrorResponse(cause: unknown, logLabel: string): { error: string; status: number; code?: string } {
  if (cause instanceof LaravelApiError) return { error: cause.message, status: cause.status };
  const { status, code } = (cause ?? {}) as { status?: number; code?: unknown };
  if (status === 401 || status === 403) {
    return { error: (cause as Error).message, status, ...(typeof code === 'string' ? { code } : {}) };
  }
  // Never return raw internal error text (e.g. key parsing details) to the browser.
  console.error(`${logLabel} error:`, cause instanceof Error ? cause.message : cause);
  return { error: 'Unable to load external data. Please try again.', status: 500 };
}

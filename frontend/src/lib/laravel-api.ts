// Server-only: uses node:crypto and secret env vars. Never import from client components.
import { createHash, createSign, randomBytes } from 'node:crypto';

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

/** Extra query parameters for a signed GET (set only by server code, never copied from the browser). */
export type LaravelQueryParams = Record<string, string | number>;

/** RFC 3986 percent-encoding: the same bytes as PHP rawurlencode(). */
const rfc3986 = (value: string) =>
  encodeURIComponent(value).replace(/[!'()*]/g, char => `%${char.charCodeAt(0).toString(16).toUpperCase()}`);

/**
 * Canonical query for X-QUERY-HASH. Must match AuthenticateApiIntegration::canonicalQuery() in Laravel:
 * pairs in the order sent, each key and value decoded then re-encoded with RFC 3986, joined `k=v` with `&`.
 */
export function canonicalQuery(search: URLSearchParams): string {
  return [...search].map(([key, value]) => `${rfc3986(key)}=${rfc3986(value)}`).join('&');
}

/**
 * Signed GET to the Laravel external API (server-only).
 * `source = 'all'` calls LARAVEL_API_PATH (/api/external/clients); any other source calls
 * /api/external/data?source=X. Laravel 5xx details are logged server-side, never returned.
 *
 * Signature (D10): without `params` the five-line signature is unchanged
 * (METHOD, path, timestamp, nonce, sha256(body)), so existing callers work with old and new Laravel.
 * With `params` the query is signed too: X-QUERY-HASH = sha256(canonicalQuery) is sent and added as a
 * sixth signed line; Laravel recomputes it from the query it received and rejects any change.
 */
export async function laravelGet(
  source: string,
  params?: LaravelQueryParams,
): Promise<{ data: unknown } & Record<string, unknown>> {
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

  const path = configuredPath.replace(/\/+$/, '');
  const endpointPath = source === 'all'
    ? path
    : path.endsWith('/clients')
      ? `${path.slice(0, -'/clients'.length)}/data`
      : '';
  if (!endpointPath) {
    throw new LaravelApiError('LARAVEL_API_PATH must end in /clients to support the selected data source.', 503);
  }

  const upstreamUrl = new URL(`${baseUrl.origin}${endpointPath}`);
  if (source !== 'all') upstreamUrl.searchParams.set('source', source);
  for (const [key, value] of Object.entries(params ?? {})) {
    if (key === 'source') throw new LaravelApiError('Invalid external data request.', 500);
    upstreamUrl.searchParams.set(key, String(value));
  }
  const timestamp = Math.floor(Date.now() / 1000).toString();
  const nonce = randomBytes(16).toString('hex');
  const bodyHash = createHash('sha256').update('').digest('hex');
  const signedLines = ['GET', upstreamUrl.pathname, timestamp, nonce, bodyHash];
  const queryHash = params ? createHash('sha256').update(canonicalQuery(upstreamUrl.searchParams)).digest('hex') : null;
  if (queryHash) signedLines.push(queryHash);
  const signer = createSign('RSA-SHA256');
  signer.update(signedLines.join('\n'));
  signer.end();
  const signature = signer.sign(privateKey, 'base64');

  const upstream = await fetch(upstreamUrl, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'X-API-KEY': apiKey,
      'X-TIMESTAMP': timestamp,
      'X-NONCE': nonce,
      'X-SIGNATURE': signature,
      ...(queryHash ? { 'X-QUERY-HASH': queryHash } : {}),
    },
    cache: 'no-store',
    signal: AbortSignal.timeout(15000),
  }).catch(() => null);

  if (!upstream) {
    console.error(`laravel-api: Laravel API unreachable at ${baseUrl.origin}`);
    throw new LaravelApiError('Unable to reach the Laravel API. Please try again later.', 503);
  }
  const body = await upstream.json().catch(() => null);
  if (!upstream.ok) {
    const message = body && typeof body === 'object' && 'message' in body && typeof body.message === 'string'
      ? body.message
      : 'Laravel returned an error.';
    if (upstream.status >= 500) {
      // Laravel 5xx messages can contain raw SQL, host and database names. Log server-side only.
      console.error(`laravel-api: Laravel ${upstream.status} for source=${source}:`, message);
      throw new LaravelApiError('This data section could not be loaded from Laravel. Please try again later.', 502);
    }
    if (upstream.status === 401 || upstream.status === 403) {
      // Laravel refused OUR server credentials (key, signature, timestamp, nonce), not the user's session.
      // Never pass 401/403 to the browser (it would look like a logged-out user). Log status, source and Laravel's
      // short message only: no headers, signature, key or response body.
      console.error(`laravel-api: Laravel refused the request (${upstream.status}) for source=${source}:`, message.slice(0, 200));
      throw new LaravelApiError('The Laravel connection was refused. Please contact support.', 502);
    }
    throw new LaravelApiError(message, upstream.status);
  }
  if (!body || typeof body !== 'object' || !('data' in body)) {
    throw new LaravelApiError('Laravel returned an unexpected JSON response.', 502);
  }
  return body as { data: unknown } & Record<string, unknown>;
}

/** Maps any thrown error to a safe JSON status + message (auth 401/403, Laravel errors, else 500). */
export function laravelErrorResponse(cause: unknown, logLabel: string): { error: string; status: number } {
  if (cause instanceof LaravelApiError) return { error: cause.message, status: cause.status };
  const status = (cause as { status?: number })?.status;
  if (status === 401 || status === 403) return { error: (cause as Error).message, status };
  // Never return raw internal error text (e.g. key parsing details) to the browser.
  console.error(`${logLabel} error:`, cause instanceof Error ? cause.message : cause);
  return { error: 'Unable to load external data. Please try again.', status: 500 };
}

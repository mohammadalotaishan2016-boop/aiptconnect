// Server-only: uses node:crypto, next/headers and the Laravel API. Never import from client components or middleware.
import { createHash } from 'node:crypto';
import { cookies } from 'next/headers';
import { BoundedTtlCache } from '../bounded-ttl-cache';
import { LaravelApiError, laravelClientMePayload, type LaravelClientPayload } from '../laravel-api';
import { clientLoginAuthority, LARAVEL_SESSION_ENDED, LARAVEL_TOKEN_COOKIE } from './laravel-session';

export const LARAVEL_SESSION_EXPIRED_MESSAGE = 'Your session has expired. Please log in again.';
const CLIENT_RECORDS_UNAVAILABLE = 'Your AIP&T records are not available in the client portal yet. Please try again later.';

/** A token Laravel accepted is trusted for this long before it is checked again (revocation delay at most this). */
const CHECK_TTL_MS = 60_000;
/** Keyed by a hash of the token (the token itself is never kept); value = the client's Laravel client/me payload. */
/** Weighted by record count so memory stays bounded even for clients with many records. */
const checkedTokens = new BoundedTtlCache<string, LaravelClientPayload>(5000, 250_000);
const payloadWeight = (payload: LaravelClientPayload) =>
  1 + Object.values(payload).reduce<number>((sum, value) => sum + (Array.isArray(value) ? value.length : 0), 0);
const tokenKey = (token: string) => createHash('sha256').update(token).digest('hex');

function sessionEnded(): Error {
  return Object.assign(new Error(LARAVEL_SESSION_EXPIRED_MESSAGE), { status: 401, code: LARAVEL_SESSION_ENDED });
}

/**
 * All clients are Laravel portal clients: a client request needs the Laravel token set at login, still valid in
 * Laravel and belonging to the same email as the Supabase session. Returns the client's whole Laravel payload
 * (profile + the client's own records, chosen by Laravel from the token). Throws 401 (code laravel_session_ended)
 * otherwise; Laravel/integration failures throw LaravelApiError (no data, no sign-out). Laravel is asked at most
 * once per CHECK_TTL_MS per token.
 */
export async function requireLaravelClientPayload(user: { email?: string | null }): Promise<LaravelClientPayload> {
  // Supabase client accounts (default) have no Laravel token: their session is valid, so it is never ended here.
  // Their Laravel records are not reachable through a client token; a friendly 503, no data.
  if (clientLoginAuthority() !== 'laravel') throw new LaravelApiError(CLIENT_RECORDS_UNAVAILABLE, 503);
  const token = (await cookies()).get(LARAVEL_TOKEN_COOKIE)?.value ?? '';
  if (!token) throw sessionEnded();
  const key = tokenKey(token);
  let payload = checkedTokens.get(key);
  if (!payload) {
    payload = (await laravelClientMePayload(token)) ?? undefined;
    if (!payload) throw sessionEnded();
    checkedTokens.set(key, payload, CHECK_TTL_MS, payloadWeight(payload));
  }
  const sessionEmail = (user.email ?? '').trim().toLowerCase();
  const laravelEmail = typeof payload.profile.email === 'string' ? payload.profile.email.trim().toLowerCase() : '';
  if (!sessionEmail || laravelEmail !== sessionEmail) throw sessionEnded();
  return payload;
}

/** Same check as requireLaravelClientPayload; returns only the client's Laravel profile. */
export async function requireLaravelClientSession(user: { email?: string | null }): Promise<Record<string, unknown>> {
  return (await requireLaravelClientPayload(user)).profile;
}

/** Drops the cached check for a token (call on logout so a revoked token is refused at once). */
export function forgetLaravelClientSession(token: string) {
  checkedTokens.delete(tokenKey(token));
}

/** True when `cause` is the 401 thrown by requireLaravelClientSession. */
export function isLaravelSessionEnded(cause: unknown): cause is Error & { status: 401; code: string } {
  return (cause as { code?: unknown } | null)?.code === LARAVEL_SESSION_ENDED;
}

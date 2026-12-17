// Server-only: uses node:crypto, next/headers and the Laravel API. Never import from client components or middleware.
import { createHash } from 'node:crypto';
import { cookies } from 'next/headers';
import { BoundedTtlCache } from '../bounded-ttl-cache';
import { laravelClientMe } from '../laravel-api';
import { LARAVEL_SESSION_ENDED, LARAVEL_TOKEN_COOKIE } from './laravel-session';

export const LARAVEL_SESSION_EXPIRED_MESSAGE = 'Your session has expired. Please log in again.';

/** A token Laravel accepted is trusted for this long before it is checked again (revocation delay at most this). */
const CHECK_TTL_MS = 60_000;
/** Keyed by a hash of the token (the token itself is never kept); value = the client's Laravel profile. */
const checkedTokens = new BoundedTtlCache<string, Record<string, unknown>>(5000);
const tokenKey = (token: string) => createHash('sha256').update(token).digest('hex');

function sessionEnded(): Error {
  return Object.assign(new Error(LARAVEL_SESSION_EXPIRED_MESSAGE), { status: 401, code: LARAVEL_SESSION_ENDED });
}

/**
 * All clients are Laravel portal clients: a client request needs the Laravel token set at login, still valid in
 * Laravel and belonging to the same email as the Supabase session. Returns the client's Laravel profile.
 * Throws 401 (code laravel_session_ended) otherwise; Laravel/integration failures throw LaravelApiError (no data,
 * no sign-out). Laravel is asked at most once per CHECK_TTL_MS per token.
 */
export async function requireLaravelClientSession(user: { email?: string | null }): Promise<Record<string, unknown>> {
  const token = (await cookies()).get(LARAVEL_TOKEN_COOKIE)?.value ?? '';
  if (!token) throw sessionEnded();
  const key = tokenKey(token);
  let profile = checkedTokens.get(key);
  if (!profile) {
    profile = (await laravelClientMe(token)) ?? undefined;
    if (!profile) throw sessionEnded();
    checkedTokens.set(key, profile, CHECK_TTL_MS);
  }
  const sessionEmail = (user.email ?? '').trim().toLowerCase();
  const laravelEmail = typeof profile.email === 'string' ? profile.email.trim().toLowerCase() : '';
  if (!sessionEmail || laravelEmail !== sessionEmail) throw sessionEnded();
  return profile;
}

/** Drops the cached check for a token (call on logout so a revoked token is refused at once). */
export function forgetLaravelClientSession(token: string) {
  checkedTokens.delete(tokenKey(token));
}

/** True when `cause` is the 401 thrown by requireLaravelClientSession. */
export function isLaravelSessionEnded(cause: unknown): cause is Error & { status: 401; code: string } {
  return (cause as { code?: unknown } | null)?.code === LARAVEL_SESSION_ENDED;
}

// Cookie names for clients who log in with their Laravel portal credentials.
// No Node imports here: middleware (Edge runtime) reads these names too.

/** httpOnly cookie holding the Laravel client token (X-CLIENT-TOKEN). Expires with the Laravel token. */
export const LARAVEL_TOKEN_COOKIE = 'aipt-laravel-token';

/**
 * httpOnly marker that this Supabase session was opened through Laravel. It outlives the token cookie,
 * so middleware can see "Laravel login, token gone" and end the session instead of keeping it open.
 */
export const LARAVEL_SESSION_COOKIE = 'aipt-laravel-session';

/** API error code: this Laravel-login session has ended (token revoked/expired); the client must sign out. */
export const LARAVEL_SESSION_ENDED = 'laravel_session_ended';

/** The marker lives at most this long (seconds); the Supabase session itself is also checked on every request. */
export const LARAVEL_SESSION_MARKER_MAX_AGE = 60 * 60 * 24 * 30;

export const laravelCookieOptions = {
  httpOnly: true,
  secure: process.env.NODE_ENV === 'production',
  sameSite: 'lax' as const,
  path: '/',
};

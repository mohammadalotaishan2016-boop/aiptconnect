import { NextRequest, NextResponse } from 'next/server';
import { laravelClientLogout } from '../../../../src/lib/laravel-api';
import { LARAVEL_SESSION_COOKIE, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';
import { forgetLaravelClientSession } from '../../../../src/lib/auth/laravel-client-session';
import { DEVICE_CHECK_COOKIE } from '../../../../src/lib/auth/session-cookies';
import { isCrossSiteRequest } from '../../../../src/lib/same-origin';

/**
 * POST /api/auth/laravel-logout — the server part of every sign-out (endBrowserSession): revokes the Laravel client
 * token (if any) and clears this app's httpOnly session cookies (Laravel token + marker, device-check cache).
 * Best effort and safe to call for every sign-out; Supabase sign-out happens in the browser as before.
 * Refused for other sites, so another website cannot sign this browser out.
 */
export async function POST(req: NextRequest) {
  if (isCrossSiteRequest(req)) return NextResponse.json({ error: 'This request is not allowed.' }, { status: 403 });
  const token = req.cookies.get(LARAVEL_TOKEN_COOKIE)?.value;
  if (token) {
    forgetLaravelClientSession(token);
    await laravelClientLogout(token);
  }
  const response = NextResponse.json({ ok: true });
  response.cookies.delete(LARAVEL_TOKEN_COOKIE);
  response.cookies.delete(LARAVEL_SESSION_COOKIE);
  response.cookies.delete(DEVICE_CHECK_COOKIE);
  return response;
}

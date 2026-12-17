import { NextRequest, NextResponse } from 'next/server';
import { laravelClientLogout } from '../../../../src/lib/laravel-api';
import { LARAVEL_SESSION_COOKIE, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';
import { forgetLaravelClientSession } from '../../../../src/lib/auth/laravel-client-session';

/**
 * POST /api/auth/laravel-logout — revokes the Laravel client token (if any) and clears its cookies.
 * Best effort and safe to call for every sign-out; Supabase sign-out happens in the browser as before.
 */
export async function POST(req: NextRequest) {
  const token = req.cookies.get(LARAVEL_TOKEN_COOKIE)?.value;
  if (token) {
    forgetLaravelClientSession(token);
    await laravelClientLogout(token);
  }
  const response = NextResponse.json({ ok: true });
  response.cookies.delete(LARAVEL_TOKEN_COOKIE);
  response.cookies.delete(LARAVEL_SESSION_COOKIE);
  return response;
}

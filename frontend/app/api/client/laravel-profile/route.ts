import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { laravelClientMe, laravelErrorResponse } from '../../../../src/lib/laravel-api';
import { LARAVEL_SESSION_COOKIE, LARAVEL_SESSION_ENDED, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };
const EXPIRED = 'Your session has expired. Please log in again.';

/**
 * GET /api/client/laravel-profile — the signed-in client's own Laravel portal profile.
 * Needs an active client Supabase session AND the Laravel token cookie set at login; the Laravel profile
 * email must match the session email, so a token left in the browser can never show another client's data.
 */
export async function GET() {
  try {
    const { user } = await requireRole(['client']);
    const cookieStore = await cookies();
    const token = cookieStore.get(LARAVEL_TOKEN_COOKIE)?.value ?? '';
    // Session opened through Laravel login: a missing/rejected token ends the session (code below);
    // the marker is kept so middleware also ends it on the next page load.
    const laravelLogin = Boolean(cookieStore.get(LARAVEL_SESSION_COOKIE)?.value);
    const ended = () => {
      const response = NextResponse.json(
        laravelLogin ? { error: EXPIRED, code: LARAVEL_SESSION_ENDED } : { error: EXPIRED },
        { status: 401, headers },
      );
      response.cookies.delete(LARAVEL_TOKEN_COOKIE);
      return response;
    };
    if (!token) return ended();

    const profile = await laravelClientMe(token);
    const sessionEmail = (user.email ?? '').trim().toLowerCase();
    const laravelEmail = typeof profile?.email === 'string' ? profile.email.trim().toLowerCase() : '';
    if (!profile || !sessionEmail || laravelEmail !== sessionEmail) return ended();
    return NextResponse.json({ data: profile }, { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'client laravel-profile route');
    return NextResponse.json({ error }, { status, headers });
  }
}

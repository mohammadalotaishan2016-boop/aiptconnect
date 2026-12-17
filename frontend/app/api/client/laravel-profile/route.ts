import { NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { laravelErrorResponse } from '../../../../src/lib/laravel-api';
import { isLaravelSessionEnded, requireLaravelClientSession } from '../../../../src/lib/auth/laravel-client-session';
import { LARAVEL_SESSION_ENDED, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * GET /api/client/laravel-profile — the signed-in client's own Laravel portal profile.
 * Needs an active client Supabase session AND a valid Laravel token for the same email (requireLaravelClientSession).
 * Otherwise 401 code laravel_session_ended: the token cookie is dropped and ClientShell signs out
 * (all clients are Laravel portal clients, so a client session without Laravel is never kept).
 */
export async function GET() {
  try {
    const { user } = await requireRole(['client']);
    const profile = await requireLaravelClientSession(user);
    return NextResponse.json({ data: profile }, { headers });
  } catch (cause) {
    if (isLaravelSessionEnded(cause)) {
      const response = NextResponse.json({ error: cause.message, code: LARAVEL_SESSION_ENDED }, { status: 401, headers });
      response.cookies.delete(LARAVEL_TOKEN_COOKIE);
      return response;
    }
    const { error, status } = laravelErrorResponse(cause, 'client laravel-profile route');
    return NextResponse.json({ error }, { status, headers });
  }
}

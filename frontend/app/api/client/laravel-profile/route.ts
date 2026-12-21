import { NextResponse } from 'next/server';
import { requireClientViewer } from '../../../../src/lib/client-page-guard';
import { ownCompanyName } from '../../../../src/lib/client-laravel-records';
import { requireRole } from '../../../../src/lib/guards';
import { laravelErrorResponse } from '../../../../src/lib/laravel-api';
import { isLaravelSessionEnded, requireLaravelClientSession } from '../../../../src/lib/auth/laravel-client-session';
import { clientLoginAuthority, LARAVEL_SESSION_ENDED, LARAVEL_TOKEN_COOKIE } from '../../../../src/lib/auth/laravel-session';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

/**
 * GET /api/client/laravel-profile — the signed-in client's own Laravel profile (header company name).
 * Supabase client accounts (default): { company_name } of the company's linked Laravel client (data: null when the
 * company has no Laravel link yet; the header keeps its fallback name).
 * Laravel login mode: needs a valid Laravel token for the same email (requireLaravelClientSession); otherwise 401
 * code laravel_session_ended: the token cookie is dropped and ClientShell signs out.
 */
export async function GET() {
  try {
    if (clientLoginAuthority() !== 'laravel') {
      const viewer = await requireClientViewer();
      const companyName = await ownCompanyName(viewer.tenantId);
      return NextResponse.json({ data: companyName ? { company_name: companyName } : null }, { headers });
    }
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

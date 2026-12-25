import { createServerClient as createSSRClient } from '@supabase/ssr';
import { createClient } from '@supabase/supabase-js';
import { NextRequest, NextResponse } from 'next/server';
import { getPublicSupabaseConfig, SUPABASE_COOKIE_OPTIONS } from './src/lib/supabase/public-config';
import { can } from './src/lib/permissions';
import { destinations, isClientPagePath, LOGIN_PATHS, loginPathFor } from './src/lib/auth/role-routing';
import { DEVICE_CHECK_COOKIE, DEVICE_FP_COOKIE } from './src/lib/auth/session-cookies';
import { awaitingPasswordSetup } from './src/lib/auth/password-setup';
import { clientLoginAuthority, LARAVEL_SESSION_COOKIE, LARAVEL_TOKEN_COOKIE } from './src/lib/auth/laravel-session';

const ADMIN_PREFIXES = ['/admin'];

const PROTECTED_PREFIXES = [
  '/overview',
  '/projects',
  '/clients',
  '/countries',
  '/requirements',
  '/procedure',
  '/services',
  '/fees',
  '/admin',
  '/spreadsheet',
  '/vat',
  '/quotations',
  '/notifications',
  '/customer-service',
  '/users',
  '/roles',
  '/audit-logs',
  '/statements',
  '/poa',
  '/schedule-of-fees',
  '/client-dashboard-cards',
  '/video-tutorials',
  '/admin-account',
  '/client-dashboard',
];

function isProtected(pathname: string) {
  return PROTECTED_PREFIXES.some(
    (prefix) => pathname === prefix || pathname.startsWith(prefix + '/'),
  );
}

function withSecurityHeaders(response: NextResponse): NextResponse {
  response.headers.set('X-Content-Type-Options', 'nosniff');
  response.headers.set('X-Frame-Options', 'DENY');
  response.headers.set('Referrer-Policy', 'strict-origin-when-cross-origin');
  return response;
}

export async function middleware(request: NextRequest) {
  const { pathname } = request.nextUrl;

  // Generate request ID for correlated logging
  const requestId = crypto.randomUUID();
  request.headers.set('x-request-id', requestId);

  if (!isProtected(pathname)) {
    const res = withSecurityHeaders(NextResponse.next());
    res.headers.set('x-request-id', requestId);
    return res;
  }

  const isClientRoute = isClientPagePath(pathname);
  const isAdminRoute = ADMIN_PREFIXES.some(
    (p) => pathname === p || pathname.startsWith(p + '/'),
  );
  // Separate login pages: client pages -> /login (client portal), every staff page -> /login-admin.
  const loginPath = loginPathFor(pathname);

  const { url: supabaseUrl, key: supabaseKey } = getPublicSupabaseConfig();

  if (!supabaseUrl || !supabaseKey) {
    const loginUrl = request.nextUrl.clone();
    loginUrl.pathname = loginPath;
    loginUrl.search = '?config_error=supabase';
    return NextResponse.redirect(loginUrl);
  }

  const response = NextResponse.next({
    request: { headers: request.headers },
  });

  const supabase = createSSRClient(
    supabaseUrl,
    supabaseKey,
    {
      cookieOptions: SUPABASE_COOKIE_OPTIONS,
      cookies: {
        getAll() {
          return request.cookies.getAll();
        },
        setAll(cookiesToSet) {
          cookiesToSet.forEach(({ name, value }) => request.cookies.set(name, value));
          cookiesToSet.forEach(({ name, value, options }) =>
            response.cookies.set(name, value, options),
          );
        },
      },
    },
  );

  const {
    data: { user },
  } = await supabase.auth.getUser();

  if (!user) {
    const loginUrl = request.nextUrl.clone();
    loginUrl.pathname = loginPath;
    loginUrl.search = '';
    return withSecurityHeaders(NextResponse.redirect(loginUrl));
  }

  // Role guard (every protected page): /admin/* is administrator only, /client-dashboard/* is client only,
  // every other protected page is a staff page (administrator and sub_administrator).
  // Role and status come from the profiles table, never from user metadata.
  {
    const { data: profile } = await supabase
      .from('profiles')
      .select('role, status')
      .eq('id', user.id)
      .maybeSingle();
    const role = profile?.status === 'active' && !awaitingPasswordSetup(user) ? String(profile.role ?? '') : '';
    const action = isAdminRoute ? 'use_admin_pages' : isClientRoute ? 'use_client_dashboard' : 'use_staff_pages';

    if (!can(role, action)) {
      const target = request.nextUrl.clone();
      // Wrong role -> own home; inactive or unknown role -> the login page for this kind of page.
      target.pathname = destinations[role as keyof typeof destinations] ?? loginPath;
      target.search = '';
      return withSecurityHeaders(NextResponse.redirect(target));
    }
  }

  // Laravel client login (only with CLIENT_LOGIN_AUTHORITY=laravel): a client page needs the cookies that only
  // /api/auth/login sets after Laravel accepted the password. Missing (Supabase-only sign-in) or expired token ->
  // the session is ended. The token itself is verified with Laravel by the client APIs (requireLaravelClientSession);
  // Edge runtime here. With Supabase client accounts (default) the Supabase session checked above is the session.
  if (
    isClientRoute &&
    clientLoginAuthority() === 'laravel' &&
    (!request.cookies.get(LARAVEL_SESSION_COOKIE)?.value || !request.cookies.get(LARAVEL_TOKEN_COOKIE)?.value)
  ) {
    await supabase.auth.signOut({ scope: 'local' }).catch(() => undefined);
    const loginUrl = request.nextUrl.clone();
    loginUrl.pathname = LOGIN_PATHS.client;
    loginUrl.search = '?session_expired=1';
    const expired = NextResponse.redirect(loginUrl);
    response.cookies.getAll().forEach((cookie) => expired.cookies.set(cookie));
    expired.cookies.delete(LARAVEL_SESSION_COOKIE);
    return withSecurityHeaders(expired);
  }

  // Device session validation for client routes
  if (isClientRoute) {
    const fp = request.cookies.get(DEVICE_FP_COOKIE)?.value;
    if (fp) {
      // Short-lived validation cache cookie (60s) to avoid DB hit on every request. Valid only for the user it was
      // set for, so a later sign-in of another account in this browser is always checked.
      const cached = request.cookies.get(DEVICE_CHECK_COOKIE)?.value;
      if (cached !== user.id) {
        const serviceUrl = process.env.NEXT_PUBLIC_SUPABASE_URL!;
        const serviceKey = process.env.SUPABASE_SERVICE_ROLE_KEY;
        if (serviceKey) {
          const admin = createClient(serviceUrl, serviceKey, {
            auth: { autoRefreshToken: false, persistSession: false },
          });
          // Check if there's an active device + active device_session for this user+fp
          const { data: device } = await admin
            .from('devices')
            .select('id')
            .eq('user_id', user.id)
            .eq('device_id', fp)
            .eq('status', 'active')
            .maybeSingle();

          if (!device) {
            // Device was revoked — sign out and redirect
            const loginUrl = request.nextUrl.clone();
            loginUrl.pathname = LOGIN_PATHS.client;
            // Clear the device cookie
            response.cookies.delete(DEVICE_FP_COOKIE);
            return NextResponse.redirect(loginUrl);
          }

          // Set a short-lived cache cookie to avoid repeated DB lookups
          response.cookies.set(DEVICE_CHECK_COOKIE, user.id, {
            httpOnly: true,
            secure: process.env.NODE_ENV === 'production',
            sameSite: 'lax',
            path: '/',
            maxAge: 60, // 60 seconds
          });
        }
      }
    }
  }

  response.headers.set('x-request-id', requestId);
  return withSecurityHeaders(response);
}

export const config = {
  matcher: [
    /*
     * Match all request paths except:
     * - _next/static, _next/image, favicon.ico, public files
     * - auth and API routes
     */
    '/((?!_next/static|_next/image|favicon.ico|images/|fonts/|api/|login|register|forgot-password|change-password|join|verify-otp).*)',
  ],
};

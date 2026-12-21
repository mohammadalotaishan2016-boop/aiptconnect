/**
 * Supabase auth cookie options for every Supabase client (browser, server, middleware, Laravel bridge). Merged over
 * @supabase/ssr defaults (path /, SameSite=Lax, readable by the app's browser code, which uses the session
 * directly): Secure in production.
 */
export const SUPABASE_COOKIE_OPTIONS = {
  path: '/',
  sameSite: 'lax' as const,
  secure: process.env.NODE_ENV === 'production',
};

export function getPublicSupabaseConfig() {
  const url = process.env.NEXT_PUBLIC_SUPABASE_URL?.trim().replace(/\/$/, '');
  const key =
    process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY?.trim()
    ?? process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY?.trim();

  return {
    url: url || null,
    key: key || null,
  };
}

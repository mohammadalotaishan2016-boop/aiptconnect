// Browser-only: the one sign-out step shared by every sign-out (logout button, idle logout, device revoked,
// client access checks). The caller then sends the browser to loginPathFor(pathname).
import { clearClientCompanyCache } from '../client-company-cache';
import { getSupabaseBrowserClient } from '../supabase/browser';

/** sessionStorage hint that the client checks passed in this tab (UI only; every page and API checks the server). */
export const CLIENT_ACCESS_HINT_KEY = 'aipt-client-access-ok';
/** sessionStorage message the login page shows once after a sign-out. */
export const AUTH_MESSAGE_KEY = 'aipt-auth-message';

/**
 * Ends this browser's session: the server clears its httpOnly cookies (Laravel token, device-check cache), the
 * client caches are cleared, then the Supabase session is ended (`scope` 'global' = every device of this user,
 * 'local' = this browser only). Never throws. `message` is shown once on the login page.
 */
export async function endBrowserSession(scope: 'global' | 'local', message?: string): Promise<void> {
  // The message is saved first: a page that reacts to the sign-out (e.g. the client shell) may open the login
  // page before signOut() returns.
  if (message) {
    try { window.sessionStorage.setItem(AUTH_MESSAGE_KEY, message); } catch { /* storage blocked */ }
  }
  await fetch('/api/auth/laravel-logout', { method: 'POST' }).catch(() => undefined);
  clearClientCompanyCache();
  try { window.sessionStorage.removeItem(CLIENT_ACCESS_HINT_KEY); } catch { /* storage blocked */ }
  const supabase = getSupabaseBrowserClient();
  if (supabase) await supabase.auth.signOut({ scope }).catch(() => undefined);
}

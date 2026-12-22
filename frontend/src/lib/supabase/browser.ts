import { safeLocalStorage } from '../safe-storage';
import { createBrowserClient } from '@supabase/ssr';
import type { SupabaseClient } from '@supabase/supabase-js';
import type { Database } from './database.types';
import { getPublicSupabaseConfig, SUPABASE_COOKIE_OPTIONS } from './public-config';

let browserClient: SupabaseClient<Database> | null | undefined;
const FEE_SYNC_ACTIVITY_KEY = 'aipt-fee-sync-activity';

export function getSupabasePublicConfig() {
  return getPublicSupabaseConfig();
}

export function setFeeSyncActivity(active: boolean) {
  if (typeof window === 'undefined') return;
  if (active) safeLocalStorage.set(FEE_SYNC_ACTIVITY_KEY, String(Date.now()));
  else safeLocalStorage.remove(FEE_SYNC_ACTIVITY_KEY);
  window.dispatchEvent(new CustomEvent('aipt-fee-sync-activity', { detail: active }));
}

export function isFeeSyncActive() {
  if (typeof window === 'undefined') return false;
  const startedAt = Number(safeLocalStorage.get(FEE_SYNC_ACTIVITY_KEY) || 0);
  return startedAt > 0 && Date.now() - startedAt < 10 * 60 * 1000;
}

export function getSupabaseBrowserClient() {
  if (browserClient !== undefined) return browserClient;

  const { url, key } = getSupabasePublicConfig();

  browserClient = url && key ? createBrowserClient<Database>(url, key, { cookieOptions: SUPABASE_COOKIE_OPTIONS }) : null;
  return browserClient;
}

export function getSupabaseFunctionUrl(path: string) {
  const url = process.env.NEXT_PUBLIC_SUPABASE_URL?.trim().replace(/\/$/, '');
  if (!url) throw Error('Supabase URL is not configured. Set NEXT_PUBLIC_SUPABASE_URL in frontend/.env.local.');
  return `${url}/functions/v1/${path.replace(/^\//, '')}`;
}

export function getSupabaseFunctionCacheMode(path: string, method = 'GET', requested?: RequestCache): RequestCache {
  if (requested) return requested;
  const endpoint = path.split(/[/?]/, 1)[0];
  return method.toUpperCase() === 'GET' && endpoint === 'fees-api' ? 'default' : 'no-store';
}

export async function getActiveSession() {
  const supabase = getSupabaseBrowserClient();
  if (!supabase) return null;

  const { data: { session }, error } = await supabase.auth.getSession();
  if (error) {
    console.warn('Supabase session lookup failed:', error.message);
    return null;
  }

  if (!session?.access_token) return null;
  return session;
}

export async function fetchSupabaseFunction(path: string, init: RequestInit & { timeoutMs?: number } = {}) {
  // Client management forms use scoped lookups, never the administrator client directory.
  if (typeof window !== 'undefined' && window.location.pathname.startsWith('/client-dashboard/') && (!init.method || init.method === 'GET')) {
    const endpoint = path.split(/[/?]/)[0];
    if (endpoint === 'quotations' && path.includes('lookup=true') && window.location.pathname === '/client-dashboard/fees') path += '&permission_page=fees';
    if (['clients','countries','services','procedures'].includes(endpoint)) {
      const query = new URLSearchParams(path.split('?')[1] || '');
      query.set('lookup',endpoint);
      path = 'client-permissions?' + query;
    }
  }
  const { timeoutMs = 15000, ...requestInit } = init;
  const cacheMode = getSupabaseFunctionCacheMode(path, requestInit.method, requestInit.cache);
  const controller = new AbortController();
  // Preserve the service timeout when a caller also cancels obsolete requests.
  const externalSignal = init.signal;
  const cancelRequest = () => controller.abort();
  if (externalSignal?.aborted) controller.abort();
  else externalSignal?.addEventListener("abort", cancelRequest, { once: true });
  const timeout = window.setTimeout(() => controller.abort(), timeoutMs);
  const headers = new Headers(init.headers);

  const supabase = getSupabaseBrowserClient();
  const { key: apiKey } = getPublicSupabaseConfig();
  if (apiKey && !headers.has('apikey')) {
    headers.set('apikey', apiKey);
  }
  if (supabase && !headers.has('Authorization')) {
    const session = await getActiveSession();
    if (session?.access_token) {
      headers.set('Authorization', `Bearer ${session.access_token}`);
    }
  }

  // Send the public project key in apikey and the signed-in user's JWT in
  // Authorization. Edge Functions use both headers for project routing and user auth.
  try {
    let response = await fetch(getSupabaseFunctionUrl(path), { ...requestInit, headers, signal: controller.signal, cache: cacheMode });
    if (response.status === 401 && supabase) {
      const { data, error } = await supabase.auth.refreshSession();
      if (!error && data.session?.access_token) {
        headers.set('Authorization', `Bearer ${data.session.access_token}`);
        response = await fetch(getSupabaseFunctionUrl(path), { ...requestInit, headers, signal: controller.signal, cache: cacheMode });
      }
    }
    // A 403 is a valid authorization decision (for example, a client opening
    // an administrator-only endpoint), not evidence that the auth session is expired.
    if (response.status === 401) {
      const body = await response.clone().json().catch(() => ({}));
      const message = typeof body?.error === 'string' ? body.error : 'Your session is no longer valid.';
      if (message.toLowerCase().includes('authentication') || message.toLowerCase().includes('administrator access') || message.toLowerCase().includes('session')) {
        if (supabase) {
          await supabase.auth.signOut({ scope: 'global' }).catch(() => undefined);
        }
        // Blocked storage must not turn this sign-out into a confusing error.
        try { window.sessionStorage.clear(); } catch { /* storage blocked */ }
        try { window.localStorage.clear(); } catch { /* storage blocked */ }
      }
    }
    return response;
  } catch (cause) {
    if (cause instanceof DOMException && cause.name === 'AbortError') throw Error('The project service took too long to respond. Check the Supabase function deployment.');
    const reason = cause instanceof Error && cause.message ? ` (${cause.message})` : '';
    throw Error(`Unable to reach the project service. Check your network connection and Supabase URL.${reason}`);
  } finally {
    window.clearTimeout(timeout);
    externalSignal?.removeEventListener("abort", cancelRequest);
  }
}

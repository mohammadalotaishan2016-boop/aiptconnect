// Per-tab cache of the signed-in client's Laravel company name (Welcome header).
// Keyed by Supabase user id; cleared on sign-out and when the session ends.

const PREFIX = 'aipt-client-company:';

export const clientCompanyCacheKey = (userId: string) => `${PREFIX}${userId}`;

export function readClientCompany(userId: string): string {
  try { return window.sessionStorage.getItem(clientCompanyCacheKey(userId)) ?? ''; } catch { return ''; }
}

export function writeClientCompany(userId: string, value: string) {
  try {
    if (value) window.sessionStorage.setItem(clientCompanyCacheKey(userId), value);
    else window.sessionStorage.removeItem(clientCompanyCacheKey(userId));
  } catch { /* storage unavailable: the name is simply re-fetched */ }
}

export function clearClientCompanyCache() {
  try {
    for (let i = window.sessionStorage.length - 1; i >= 0; i -= 1) {
      const key = window.sessionStorage.key(i);
      if (key?.startsWith(PREFIX)) window.sessionStorage.removeItem(key);
    }
  } catch { /* storage unavailable */ }
}

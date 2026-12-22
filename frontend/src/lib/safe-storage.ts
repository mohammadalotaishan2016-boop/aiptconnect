// Browser-only. sessionStorage can be blocked (some private windows, blocked site data): reading it then throws.
// Every helper here swallows that, so a page never crashes because storage is unavailable.

export const safeSessionStorage = {
  get(key: string): string | null {
    try { return window.sessionStorage.getItem(key); } catch { return null; }
  },
  set(key: string, value: string): void {
    try { window.sessionStorage.setItem(key, value); } catch { /* blocked */ }
  },
  remove(key: string): void {
    try { window.sessionStorage.removeItem(key); } catch { /* blocked */ }
  },
};

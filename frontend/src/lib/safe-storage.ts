// Browser-only. sessionStorage / localStorage can be blocked (some private windows, blocked site data): using them
// then throws. Every helper here swallows that, so a page never crashes because storage is unavailable.

type SafeStorage = {
  get(key: string): string | null;
  set(key: string, value: string): void;
  remove(key: string): void;
};

function safeStorage(area: () => Storage): SafeStorage {
  return {
    get(key) {
      try { return area().getItem(key); } catch { return null; }
    },
    set(key, value) {
      try { area().setItem(key, value); } catch { /* blocked */ }
    },
    remove(key) {
      try { area().removeItem(key); } catch { /* blocked */ }
    },
  };
}

export const safeSessionStorage = safeStorage(() => window.sessionStorage);
export const safeLocalStorage = safeStorage(() => window.localStorage);

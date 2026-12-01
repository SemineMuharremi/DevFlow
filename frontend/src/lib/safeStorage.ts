/**
 * localStorage can throw (private browsing, disabled storage, SSR, or an
 * incomplete test environment) — every access goes through here so the app
 * degrades to in-memory-only behavior instead of crashing.
 */
export const safeStorage = {
  get(key: string): string | null {
    try {
      return localStorage.getItem(key)
    } catch {
      return null
    }
  },
  set(key: string, value: string): void {
    try {
      localStorage.setItem(key, value)
    } catch {
      // non-fatal
    }
  },
  remove(key: string): void {
    try {
      localStorage.removeItem(key)
    } catch {
      // non-fatal
    }
  },
}

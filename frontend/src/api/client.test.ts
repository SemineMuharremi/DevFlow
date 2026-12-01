import { describe, expect, it } from 'vitest'
import { shouldTriggerUnauthenticated } from './client'

describe('shouldTriggerUnauthenticated', () => {
  it('does not fire for a 401 on the /me self-probe (not logged in yet is not a session expiry)', () => {
    // Regression test: this exact case previously triggered AuthProvider's
    // queryClient.clear() from inside the /me query's own error handling,
    // which wiped the in-flight query and caused it to refetch — 401ing and
    // clearing forever, which looked like the app being stuck on "Loading…"
    // for every logged-out visitor.
    expect(shouldTriggerUnauthenticated({ config: { url: '/me' }, response: { status: 401 } } as never)).toBe(false)
  })

  it('fires for a 401 on any other endpoint (a real session expiry mid-use)', () => {
    expect(shouldTriggerUnauthenticated({ config: { url: '/projects' }, response: { status: 401 } } as never)).toBe(true)
  })

  it('does not fire for non-401 errors', () => {
    expect(shouldTriggerUnauthenticated({ config: { url: '/projects' }, response: { status: 500 } } as never)).toBe(false)
  })

  it('does not fire when there is no response at all (network error)', () => {
    expect(shouldTriggerUnauthenticated({ config: { url: '/projects' }, response: undefined } as never)).toBe(false)
  })
})

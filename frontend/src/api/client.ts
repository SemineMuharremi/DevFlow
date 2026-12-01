import axios, { AxiosError } from 'axios'
import { safeStorage } from '@/lib/safeStorage'

const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000'

export const apiClient = axios.create({
  baseURL: `${API_URL}/api/v1`,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
  },
})

let csrfCookiePromise: Promise<void> | null = null

/**
 * Sanctum's SPA auth needs a CSRF cookie fetched once per session before any
 * state-changing request (docs/07-security.md). Idempotent — safe to call
 * before every mutating request without refetching repeatedly.
 */
export function ensureCsrfCookie(): Promise<void> {
  if (!csrfCookiePromise) {
    csrfCookiePromise = axios
      .get(`${API_URL}/sanctum/csrf-cookie`, { withCredentials: true })
      .then(() => undefined)
      .catch((error) => {
        csrfCookiePromise = null
        throw error
      })
  }

  return csrfCookiePromise
}

export function resetCsrfCookieCache(): void {
  csrfCookiePromise = null
}

apiClient.interceptors.request.use(async (config) => {
  const method = config.method?.toUpperCase()

  if (method && method !== 'GET' && method !== 'HEAD') {
    await ensureCsrfCookie()
  }

  return config
})

const ACTIVE_ORG_STORAGE_KEY = 'devflow:active-organization-id'

let activeOrganizationId: number | null = (() => {
  const stored = safeStorage.get(ACTIVE_ORG_STORAGE_KEY)
  return stored ? Number(stored) : null
})()

export function getActiveOrganizationId(): number | null {
  return activeOrganizationId
}

export function setActiveOrganizationId(id: number | null): void {
  activeOrganizationId = id

  if (id === null) {
    safeStorage.remove(ACTIVE_ORG_STORAGE_KEY)
  } else {
    safeStorage.set(ACTIVE_ORG_STORAGE_KEY, String(id))
  }
}

apiClient.interceptors.request.use((config) => {
  if (activeOrganizationId !== null && !config.headers.has('X-Organization-Id')) {
    config.headers.set('X-Organization-Id', String(activeOrganizationId))
  }

  return config
})

type UnauthenticatedListener = () => void
let unauthenticatedListener: UnauthenticatedListener | null = null

/** Registered once by AuthProvider so a 401 on any protected endpoint clears auth state and redirects to login. */
export function onUnauthenticated(listener: UnauthenticatedListener): void {
  unauthenticatedListener = listener
}

/**
 * GET /me is the "am I logged in?" probe itself — a 401 there just means
 * "not logged in yet", which AuthProvider already handles via its own query
 * state. Firing the global reset for that case too would clear the query
 * cache out from under that same in-flight query, causing it to refetch and
 * 401 again forever (a real infinite-loop bug this exact check caught —
 * see client.test.ts).
 */
export function shouldTriggerUnauthenticated(error: Pick<AxiosError, 'config' | 'response'>): boolean {
  const isSelfProbe = error.config?.url === '/me'

  return error.response?.status === 401 && !isSelfProbe
}

apiClient.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (shouldTriggerUnauthenticated(error)) {
      unauthenticatedListener?.()
    }

    return Promise.reject(error)
  },
)

export interface ApiErrorBody {
  message: string
  errors?: Record<string, string[]>
  code?: string
}

export function isApiError(error: unknown): error is AxiosError<ApiErrorBody> {
  return axios.isAxiosError(error)
}

export function apiErrorMessage(error: unknown, fallback = 'Something went wrong.'): string {
  if (isApiError(error) && error.response?.data?.message) {
    return error.response.data.message
  }

  return fallback
}

export function apiErrorCode(error: unknown): string | undefined {
  if (isApiError(error)) {
    return error.response?.data?.code
  }

  return undefined
}

export function apiFieldErrors(error: unknown): Record<string, string[]> | undefined {
  if (isApiError(error)) {
    return error.response?.data?.errors
  }

  return undefined
}

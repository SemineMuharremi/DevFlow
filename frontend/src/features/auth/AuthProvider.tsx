import { useQuery, useQueryClient } from '@tanstack/react-query'
import { createContext, type ReactNode, useEffect } from 'react'
import { onUnauthenticated, resetCsrfCookieCache, setActiveOrganizationId } from '@/api/client'
import type { AuthenticatedUser } from '@/types/domain'
import { fetchCurrentUser } from './api'

export interface AuthContextValue {
  user: AuthenticatedUser | undefined
  isLoading: boolean
  isAuthenticated: boolean
}

export const AuthContext = createContext<AuthContextValue | undefined>(undefined)

export const AUTH_QUERY_KEY = ['auth', 'me'] as const

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()

  const { data: user, isLoading } = useQuery({
    queryKey: AUTH_QUERY_KEY,
    queryFn: fetchCurrentUser,
    retry: false,
    staleTime: 5 * 60 * 1000,
  })

  useEffect(() => {
    // Fires on a 401 from any already-authenticated request (session expired
    // mid-use) — not from the initial /me probe itself, see client.ts.
    onUnauthenticated(() => {
      queryClient.clear()
      resetCsrfCookieCache()
      setActiveOrganizationId(null)
    })
  }, [queryClient])

  return (
    <AuthContext.Provider value={{ user, isLoading, isAuthenticated: !!user }}>{children}</AuthContext.Provider>
  )
}

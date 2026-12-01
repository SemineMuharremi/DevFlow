import { useQueryClient } from '@tanstack/react-query'
import { createContext, type ReactNode, useEffect, useMemo, useState } from 'react'
import { getActiveOrganizationId, setActiveOrganizationId } from '@/api/client'
import type { Organization } from '@/types/domain'
import { useOrganizations } from './hooks'

export interface OrganizationContextValue {
  organizations: Organization[]
  activeOrganization: Organization | null
  isLoading: boolean
  switchOrganization: (organizationId: number) => void
}

export const OrganizationContext = createContext<OrganizationContextValue | undefined>(undefined)

export function OrganizationProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()
  const { data: organizations = [], isLoading } = useOrganizations()

  // Tracked as real state (not read imperatively inside a memo) so a switch
  // always triggers a re-render — TanStack Query's structural sharing can
  // return the *same* `organizations` array reference after a refetch,
  // which would otherwise leave a memo keyed only on `organizations` stale.
  const [activeId, setActiveId] = useState<number | null>(() => getActiveOrganizationId())

  const activeOrganization = useMemo(
    () => organizations.find((org) => org.id === activeId) ?? organizations[0] ?? null,
    [organizations, activeId],
  )

  useEffect(() => {
    if (activeOrganization && activeOrganization.id !== getActiveOrganizationId()) {
      setActiveOrganizationId(activeOrganization.id)
      setActiveId(activeOrganization.id)
    }
  }, [activeOrganization])

  const switchOrganization = (organizationId: number) => {
    if (organizationId === getActiveOrganizationId()) return

    setActiveOrganizationId(organizationId)
    setActiveId(organizationId)
    // Every org-scoped resource (projects, issues, sprints, analytics, ...) depends on
    // the active organization header — the safest invalidation is "everything but auth".
    queryClient.invalidateQueries({ predicate: (query) => query.queryKey[0] !== 'auth' })
  }

  return (
    <OrganizationContext.Provider value={{ organizations, activeOrganization, isLoading, switchOrganization }}>
      {children}
    </OrganizationContext.Provider>
  )
}

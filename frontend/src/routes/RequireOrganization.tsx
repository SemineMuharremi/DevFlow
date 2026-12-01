import { Navigate, Outlet } from 'react-router-dom'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'

export function RequireOrganization() {
  const { activeOrganization, isLoading } = useActiveOrganization()

  if (isLoading) {
    return <div className="flex min-h-screen items-center justify-center text-sm text-muted-foreground">Loading…</div>
  }

  if (!activeOrganization) {
    return <Navigate to="/organizations/new" replace />
  }

  return <Outlet />
}

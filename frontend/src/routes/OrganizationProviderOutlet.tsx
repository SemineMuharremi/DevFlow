import { Outlet } from 'react-router-dom'
import { OrganizationProvider } from '@/features/organizations/OrganizationContext'

export function OrganizationProviderOutlet() {
  return (
    <OrganizationProvider>
      <Outlet />
    </OrganizationProvider>
  )
}

import { useContext } from 'react'
import { OrganizationContext } from './OrganizationContext'

export function useActiveOrganization() {
  const context = useContext(OrganizationContext)

  if (!context) {
    throw new Error('useActiveOrganization must be used within an OrganizationProvider')
  }

  return context
}

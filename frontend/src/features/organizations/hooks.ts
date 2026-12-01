import { useQuery } from '@tanstack/react-query'
import * as organizationsApi from './api'
import { organizationKeys } from './queries'

export function useOrganizations() {
  return useQuery({ queryKey: organizationKeys.list(), queryFn: organizationsApi.listOrganizations })
}

export function useOrganization(id: number | null) {
  return useQuery({
    queryKey: organizationKeys.detail(id ?? 0),
    queryFn: () => organizationsApi.getOrganization(id!),
    enabled: id !== null,
  })
}

export function useOrganizationMembers(organizationId: number | null) {
  return useQuery({
    queryKey: organizationKeys.members(organizationId ?? 0),
    queryFn: () => organizationsApi.listMembers(organizationId!),
    enabled: organizationId !== null,
  })
}

export function useOrganizationInvitations(organizationId: number | null) {
  return useQuery({
    queryKey: organizationKeys.invitations(organizationId ?? 0),
    queryFn: () => organizationsApi.listInvitations(organizationId!),
    enabled: organizationId !== null,
  })
}

export function useOrganizationSettings(organizationId: number | null) {
  return useQuery({
    queryKey: organizationKeys.settings(organizationId ?? 0),
    queryFn: () => organizationsApi.getSettings(organizationId!),
    enabled: organizationId !== null,
  })
}

export function useOrganizationActivity(organizationId: number | null) {
  return useQuery({
    queryKey: organizationKeys.activity(organizationId ?? 0),
    queryFn: () => organizationsApi.getOrganizationActivity(organizationId!),
    enabled: organizationId !== null,
  })
}

export function useOrganizationAnalytics(organizationId: number | null) {
  return useQuery({
    queryKey: organizationKeys.analytics(organizationId ?? 0),
    queryFn: () => organizationsApi.getOrganizationAnalyticsOverview(organizationId!),
    enabled: organizationId !== null,
  })
}

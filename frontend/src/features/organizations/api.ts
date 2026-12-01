import { apiClient } from '@/api/client'
import type { OrganizationRole, PaginatedResponse, ResourceResponse } from '@/types/api'
import type {
  ActivityLogEntry,
  Organization,
  OrganizationAnalyticsOverview,
  OrganizationInvitation,
  OrganizationMember,
} from '@/types/domain'

export async function listOrganizations(): Promise<Organization[]> {
  const { data } = await apiClient.get<ResourceResponse<Organization[]>>('/organizations')
  return data.data
}

export async function createOrganization(payload: { name: string }): Promise<Organization> {
  const { data } = await apiClient.post<ResourceResponse<Organization>>('/organizations', payload)
  return data.data
}

export async function getOrganization(id: number): Promise<Organization> {
  const { data } = await apiClient.get<ResourceResponse<Organization>>(`/organizations/${id}`)
  return data.data
}

export async function updateOrganization(id: number, payload: { name: string }): Promise<Organization> {
  const { data } = await apiClient.patch<ResourceResponse<Organization>>(`/organizations/${id}`, payload)
  return data.data
}

export async function listMembers(organizationId: number): Promise<OrganizationMember[]> {
  const { data } = await apiClient.get<ResourceResponse<OrganizationMember[]>>(`/organizations/${organizationId}/members`)
  return data.data
}

export async function updateMemberRole(
  organizationId: number,
  memberId: number,
  role: OrganizationRole,
): Promise<OrganizationMember> {
  const { data } = await apiClient.patch<ResourceResponse<OrganizationMember>>(
    `/organizations/${organizationId}/members/${memberId}`,
    { role },
  )
  return data.data
}

export async function removeMember(organizationId: number, memberId: number): Promise<void> {
  await apiClient.delete(`/organizations/${organizationId}/members/${memberId}`)
}

export async function listInvitations(organizationId: number): Promise<OrganizationInvitation[]> {
  const { data } = await apiClient.get<ResourceResponse<OrganizationInvitation[]>>(
    `/organizations/${organizationId}/invitations`,
  )
  return data.data
}

export async function inviteMember(
  organizationId: number,
  payload: { email: string; role: Exclude<OrganizationRole, 'owner'> },
): Promise<OrganizationInvitation> {
  const { data } = await apiClient.post<ResourceResponse<OrganizationInvitation>>(
    `/organizations/${organizationId}/invitations`,
    payload,
  )
  return data.data
}

export async function revokeInvitation(organizationId: number, invitationId: number): Promise<void> {
  await apiClient.delete(`/organizations/${organizationId}/invitations/${invitationId}`)
}

export async function acceptInvitation(token: string): Promise<void> {
  await apiClient.post(`/invitations/${token}/accept`)
}

export async function getSettings(organizationId: number): Promise<Record<string, unknown>> {
  const { data } = await apiClient.get<ResourceResponse<Record<string, unknown>>>(`/organizations/${organizationId}/settings`)
  return data.data
}

export async function updateSettings(organizationId: number, settings: Record<string, unknown>): Promise<Record<string, unknown>> {
  const { data } = await apiClient.patch<ResourceResponse<Record<string, unknown>>>(
    `/organizations/${organizationId}/settings`,
    { settings },
  )
  return data.data
}

export async function getOrganizationAnalyticsOverview(organizationId: number): Promise<OrganizationAnalyticsOverview> {
  const { data } = await apiClient.get<ResourceResponse<OrganizationAnalyticsOverview>>(
    `/organizations/${organizationId}/analytics/overview`,
  )
  return data.data
}

export async function getOrganizationActivity(organizationId: number): Promise<ActivityLogEntry[]> {
  const { data } = await apiClient.get<PaginatedResponse<ActivityLogEntry>>(`/organizations/${organizationId}/activity`)
  return data.data
}

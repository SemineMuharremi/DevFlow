import { useMutation, useQueryClient } from '@tanstack/react-query'
import type { OrganizationRole } from '@/types/api'
import * as organizationsApi from './api'
import { organizationKeys } from './queries'

export function useCreateOrganization() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: organizationsApi.createOrganization,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.list() })
    },
  })
}

export function useUpdateOrganization(organizationId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: { name: string }) => organizationsApi.updateOrganization(organizationId, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.list() })
      queryClient.invalidateQueries({ queryKey: organizationKeys.detail(organizationId) })
    },
  })
}

export function useInviteMember(organizationId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: { email: string; role: Exclude<OrganizationRole, 'owner'> }) =>
      organizationsApi.inviteMember(organizationId, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.invitations(organizationId) })
    },
  })
}

export function useRevokeInvitation(organizationId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (invitationId: number) => organizationsApi.revokeInvitation(organizationId, invitationId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.invitations(organizationId) })
    },
  })
}

export function useUpdateMemberRole(organizationId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ memberId, role }: { memberId: number; role: OrganizationRole }) =>
      organizationsApi.updateMemberRole(organizationId, memberId, role),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.members(organizationId) })
    },
  })
}

export function useRemoveMember(organizationId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (memberId: number) => organizationsApi.removeMember(organizationId, memberId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.members(organizationId) })
    },
  })
}

export function useAcceptInvitation() {
  return useMutation({ mutationFn: organizationsApi.acceptInvitation })
}

export function useUpdateSettings(organizationId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (settings: Record<string, unknown>) => organizationsApi.updateSettings(organizationId, settings),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: organizationKeys.settings(organizationId) })
    },
  })
}

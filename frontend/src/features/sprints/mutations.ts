import { useMutation, useQueryClient } from '@tanstack/react-query'
import * as sprintsApi from './api'
import { sprintKeys } from './queries'

export function useCreateSprint(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: { name: string; goal?: string; starts_on: string; ends_on: string }) =>
      sprintsApi.createSprint(projectId, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: sprintKeys.list(projectId) }),
  })
}

export function useStartSprint(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (sprintId: number) => sprintsApi.startSprint(projectId, sprintId),
    onSuccess: (sprint) => {
      queryClient.invalidateQueries({ queryKey: sprintKeys.list(projectId) })
      queryClient.invalidateQueries({ queryKey: sprintKeys.detail(projectId, sprint.id) })
    },
  })
}

export function useCloseSprint(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (sprintId: number) => sprintsApi.closeSprint(projectId, sprintId),
    onSuccess: (sprint) => {
      queryClient.invalidateQueries({ queryKey: sprintKeys.list(projectId) })
      queryClient.invalidateQueries({ queryKey: sprintKeys.detail(projectId, sprint.id) })
      queryClient.invalidateQueries({ queryKey: sprintKeys.burndown(projectId, sprint.id) })
      queryClient.invalidateQueries({ queryKey: ['projects', projectId, 'analytics'] })
    },
  })
}

export function useAddIssueToSprint(projectId: number, sprintId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (issueId: number) => sprintsApi.addIssueToSprint(projectId, sprintId, issueId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: sprintKeys.burndown(projectId, sprintId) }),
  })
}

export function useRemoveIssueFromSprint(projectId: number, sprintId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (issueId: number) => sprintsApi.removeIssueFromSprint(projectId, sprintId, issueId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: sprintKeys.burndown(projectId, sprintId) }),
  })
}

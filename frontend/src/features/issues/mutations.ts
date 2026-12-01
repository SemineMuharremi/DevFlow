import { useMutation, useQueryClient } from '@tanstack/react-query'
import * as issuesApi from './api'
import type { CreateIssuePayload } from './api'
import { issueKeys } from './queries'

function invalidateProjectIssues(queryClient: ReturnType<typeof useQueryClient>, projectId: number) {
  queryClient.invalidateQueries({ queryKey: ['projects', projectId, 'issues'] })
  queryClient.invalidateQueries({ queryKey: ['projects', projectId, 'analytics'] })
}

export function useCreateIssue(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: CreateIssuePayload) => issuesApi.createIssue(projectId, payload),
    onSuccess: () => invalidateProjectIssues(queryClient, projectId),
  })
}

export function useUpdateIssue(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ issueId, payload }: { issueId: number; payload: Partial<CreateIssuePayload> }) =>
      issuesApi.updateIssue(projectId, issueId, payload),
    onSuccess: (issue) => {
      invalidateProjectIssues(queryClient, projectId)
      queryClient.invalidateQueries({ queryKey: issueKeys.detail(projectId, issue.id) })
      queryClient.invalidateQueries({ queryKey: issueKeys.activity(projectId, issue.id) })
    },
  })
}

export function useDeleteIssue(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (issueId: number) => issuesApi.deleteIssue(projectId, issueId),
    onSuccess: () => invalidateProjectIssues(queryClient, projectId),
  })
}

export function useAddDependency(projectId: number, issueId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: { depends_on_issue_id: number; type: 'blocks' | 'relates_to' }) =>
      issuesApi.addDependency(projectId, issueId, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: issueKeys.dependencies(projectId, issueId) }),
  })
}

export function useRemoveDependency(projectId: number, issueId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (dependencyId: number) => issuesApi.removeDependency(projectId, issueId, dependencyId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: issueKeys.dependencies(projectId, issueId) }),
  })
}

export function useCreateStatus(organizationId: number) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload: { name: string; category: string; position?: number }) => issuesApi.createStatus(organizationId, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: issueKeys.statuses(organizationId) }),
  })
}

export function useCreatePriority(organizationId: number) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload: { name: string; level: number }) => issuesApi.createPriority(organizationId, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: issueKeys.priorities(organizationId) }),
  })
}

export function useCreateLabel(organizationId: number) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload: { name: string; color: string }) => issuesApi.createLabel(organizationId, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: issueKeys.labels(organizationId) }),
  })
}

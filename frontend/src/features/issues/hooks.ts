import { useQuery } from '@tanstack/react-query'
import * as issuesApi from './api'
import type { IssueFilters } from './api'
import { issueKeys } from './queries'

export function useStatuses(organizationId: number | null) {
  return useQuery({
    queryKey: issueKeys.statuses(organizationId ?? 0),
    queryFn: () => issuesApi.listStatuses(organizationId!),
    enabled: organizationId !== null,
  })
}

export function usePriorities(organizationId: number | null) {
  return useQuery({
    queryKey: issueKeys.priorities(organizationId ?? 0),
    queryFn: () => issuesApi.listPriorities(organizationId!),
    enabled: organizationId !== null,
  })
}

export function useLabels(organizationId: number | null) {
  return useQuery({
    queryKey: issueKeys.labels(organizationId ?? 0),
    queryFn: () => issuesApi.listLabels(organizationId!),
    enabled: organizationId !== null,
  })
}

export function useIssues(projectId: number | null, filters: IssueFilters = {}) {
  return useQuery({
    queryKey: issueKeys.list(projectId ?? 0, filters),
    queryFn: () => issuesApi.listIssues(projectId!, filters),
    enabled: projectId !== null,
  })
}

export function useIssue(projectId: number | null, issueId: number | null) {
  return useQuery({
    queryKey: issueKeys.detail(projectId ?? 0, issueId ?? 0),
    queryFn: () => issuesApi.getIssue(projectId!, issueId!),
    enabled: projectId !== null && issueId !== null,
  })
}

export function useIssueDependencies(projectId: number | null, issueId: number | null) {
  return useQuery({
    queryKey: issueKeys.dependencies(projectId ?? 0, issueId ?? 0),
    queryFn: () => issuesApi.listDependencies(projectId!, issueId!),
    enabled: projectId !== null && issueId !== null,
  })
}

export function useIssueActivity(projectId: number | null, issueId: number | null) {
  return useQuery({
    queryKey: issueKeys.activity(projectId ?? 0, issueId ?? 0),
    queryFn: () => issuesApi.listIssueActivity(projectId!, issueId!),
    enabled: projectId !== null && issueId !== null,
  })
}

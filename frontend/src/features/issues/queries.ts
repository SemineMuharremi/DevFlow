import type { IssueFilters } from './api'

export const issueKeys = {
  statuses: (orgId: number) => ['organizations', orgId, 'statuses'] as const,
  priorities: (orgId: number) => ['organizations', orgId, 'priorities'] as const,
  labels: (orgId: number) => ['organizations', orgId, 'labels'] as const,
  list: (projectId: number, filters: IssueFilters) => ['projects', projectId, 'issues', filters] as const,
  detail: (projectId: number, issueId: number) => ['projects', projectId, 'issues', issueId] as const,
  activity: (projectId: number, issueId: number) => ['projects', projectId, 'issues', issueId, 'activity'] as const,
  dependencies: (projectId: number, issueId: number) => ['projects', projectId, 'issues', issueId, 'dependencies'] as const,
}

import { apiClient } from '@/api/client'
import type { PaginatedResponse, ResourceResponse } from '@/types/api'
import type {
  ActivityLogEntry,
  Issue,
  IssueDependency,
  IssuePriority,
  IssueStatus,
  Label,
} from '@/types/domain'

// --- Reference data (org-scoped) ---

export async function listStatuses(organizationId: number): Promise<IssueStatus[]> {
  const { data } = await apiClient.get<ResourceResponse<IssueStatus[]>>(`/organizations/${organizationId}/statuses`)
  return data.data
}

export async function createStatus(organizationId: number, payload: { name: string; category: string; position?: number }): Promise<IssueStatus> {
  const { data } = await apiClient.post<ResourceResponse<IssueStatus>>(`/organizations/${organizationId}/statuses`, payload)
  return data.data
}

export async function deleteStatus(organizationId: number, statusId: number): Promise<void> {
  await apiClient.delete(`/organizations/${organizationId}/statuses/${statusId}`)
}

export async function listPriorities(organizationId: number): Promise<IssuePriority[]> {
  const { data } = await apiClient.get<ResourceResponse<IssuePriority[]>>(`/organizations/${organizationId}/priorities`)
  return data.data
}

export async function createPriority(organizationId: number, payload: { name: string; level: number }): Promise<IssuePriority> {
  const { data } = await apiClient.post<ResourceResponse<IssuePriority>>(`/organizations/${organizationId}/priorities`, payload)
  return data.data
}

export async function deletePriority(organizationId: number, priorityId: number): Promise<void> {
  await apiClient.delete(`/organizations/${organizationId}/priorities/${priorityId}`)
}

export async function listLabels(organizationId: number): Promise<Label[]> {
  const { data } = await apiClient.get<ResourceResponse<Label[]>>(`/organizations/${organizationId}/labels`)
  return data.data
}

export async function createLabel(organizationId: number, payload: { name: string; color: string }): Promise<Label> {
  const { data } = await apiClient.post<ResourceResponse<Label>>(`/organizations/${organizationId}/labels`, payload)
  return data.data
}

export async function deleteLabel(organizationId: number, labelId: number): Promise<void> {
  await apiClient.delete(`/organizations/${organizationId}/labels/${labelId}`)
}

// --- Issues ---

export interface IssueFilters {
  status_id?: number
  priority_id?: number
  assignee_id?: number
  type?: string
  label_id?: number
  parent_issue_id?: number
  sort?: string
  per_page?: number
}

export async function listIssues(projectId: number, filters: IssueFilters = {}): Promise<PaginatedResponse<Issue>> {
  // Built explicitly (not via axios's `params` object) to guarantee Laravel's
  // filter[key]=value bracket syntax rather than relying on axios's
  // undocumented nested-object serialization.
  const searchParams = new URLSearchParams()
  searchParams.set('per_page', String(filters.per_page ?? 100))
  if (filters.sort) searchParams.set('sort', filters.sort)
  if (filters.status_id) searchParams.set('filter[status_id]', String(filters.status_id))
  if (filters.priority_id) searchParams.set('filter[priority_id]', String(filters.priority_id))
  if (filters.assignee_id) searchParams.set('filter[assignee_id]', String(filters.assignee_id))
  if (filters.type) searchParams.set('filter[type]', filters.type)
  if (filters.label_id) searchParams.set('filter[label_id]', String(filters.label_id))
  if (filters.parent_issue_id) searchParams.set('filter[parent_issue_id]', String(filters.parent_issue_id))

  const { data } = await apiClient.get<PaginatedResponse<Issue>>(`/projects/${projectId}/issues?${searchParams.toString()}`)
  return data
}

export async function getIssue(projectId: number, issueId: number): Promise<Issue> {
  const { data } = await apiClient.get<ResourceResponse<Issue>>(`/projects/${projectId}/issues/${issueId}`)
  return data.data
}

export interface CreateIssuePayload {
  title: string
  description?: string
  type: string
  status_id: number
  priority_id?: number
  assignee_id?: number
  parent_issue_id?: number
  due_date?: string
  estimate_points?: number
  label_ids?: number[]
}

export async function createIssue(projectId: number, payload: CreateIssuePayload): Promise<Issue> {
  const { data } = await apiClient.post<ResourceResponse<Issue>>(`/projects/${projectId}/issues`, payload)
  return data.data
}

export async function updateIssue(projectId: number, issueId: number, payload: Partial<CreateIssuePayload>): Promise<Issue> {
  const { data } = await apiClient.patch<ResourceResponse<Issue>>(`/projects/${projectId}/issues/${issueId}`, payload)
  return data.data
}

export async function deleteIssue(projectId: number, issueId: number): Promise<void> {
  await apiClient.delete(`/projects/${projectId}/issues/${issueId}`)
}

export async function listIssueActivity(projectId: number, issueId: number): Promise<ActivityLogEntry[]> {
  const { data } = await apiClient.get<PaginatedResponse<ActivityLogEntry>>(`/projects/${projectId}/issues/${issueId}/activity`)
  return data.data
}

export interface IssueDependencySummary {
  id: number
  type: 'blocks' | 'relates_to'
  issue: { id: number; code: string; title: string }
}

export interface IssueDependenciesResponse {
  outgoing: IssueDependencySummary[]
  incoming: IssueDependencySummary[]
}

export async function listDependencies(projectId: number, issueId: number): Promise<IssueDependenciesResponse> {
  const { data } = await apiClient.get<ResourceResponse<IssueDependenciesResponse>>(
    `/projects/${projectId}/issues/${issueId}/dependencies`,
  )
  return data.data
}

export async function addDependency(
  projectId: number,
  issueId: number,
  payload: { depends_on_issue_id: number; type: 'blocks' | 'relates_to' },
): Promise<IssueDependency> {
  const { data } = await apiClient.post<ResourceResponse<IssueDependency>>(
    `/projects/${projectId}/issues/${issueId}/dependencies`,
    payload,
  )
  return data.data
}

export async function removeDependency(projectId: number, issueId: number, dependencyId: number): Promise<void> {
  await apiClient.delete(`/projects/${projectId}/issues/${issueId}/dependencies/${dependencyId}`)
}

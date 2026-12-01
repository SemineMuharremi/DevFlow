import { apiClient } from '@/api/client'
import type { PaginatedResponse, ResourceResponse } from '@/types/api'
import type { BurndownResponse, Sprint, SprintIssue } from '@/types/domain'

export async function listSprints(projectId: number): Promise<Sprint[]> {
  const { data } = await apiClient.get<PaginatedResponse<Sprint>>(`/projects/${projectId}/sprints`)
  return data.data
}

export async function getSprint(projectId: number, sprintId: number): Promise<Sprint> {
  const { data } = await apiClient.get<ResourceResponse<Sprint>>(`/projects/${projectId}/sprints/${sprintId}`)
  return data.data
}

export async function createSprint(
  projectId: number,
  payload: { name: string; goal?: string; starts_on: string; ends_on: string },
): Promise<Sprint> {
  const { data } = await apiClient.post<ResourceResponse<Sprint>>(`/projects/${projectId}/sprints`, payload)
  return data.data
}

export async function startSprint(projectId: number, sprintId: number): Promise<Sprint> {
  const { data } = await apiClient.post<ResourceResponse<Sprint>>(`/projects/${projectId}/sprints/${sprintId}/start`)
  return data.data
}

export async function closeSprint(projectId: number, sprintId: number): Promise<Sprint> {
  const { data } = await apiClient.post<ResourceResponse<Sprint>>(`/projects/${projectId}/sprints/${sprintId}/close`)
  return data.data
}

export async function addIssueToSprint(projectId: number, sprintId: number, issueId: number): Promise<SprintIssue> {
  const { data } = await apiClient.post<ResourceResponse<SprintIssue>>(`/projects/${projectId}/sprints/${sprintId}/issues`, {
    issue_id: issueId,
  })
  return data.data
}

export async function removeIssueFromSprint(projectId: number, sprintId: number, issueId: number): Promise<void> {
  await apiClient.delete(`/projects/${projectId}/sprints/${sprintId}/issues/${issueId}`)
}

export async function getBurndown(projectId: number, sprintId: number): Promise<BurndownResponse> {
  const { data } = await apiClient.get<ResourceResponse<BurndownResponse>>(`/projects/${projectId}/sprints/${sprintId}/burndown`)
  return data.data
}

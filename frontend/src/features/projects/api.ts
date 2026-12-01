import { apiClient } from '@/api/client'
import type { PaginatedResponse, ResourceResponse } from '@/types/api'
import type { Project, ProjectAnalyticsOverview, ProjectMember, VelocityPoint } from '@/types/domain'

interface MessageResponse {
  message: string
}

export async function listProjects(): Promise<Project[]> {
  const { data } = await apiClient.get<PaginatedResponse<Project>>('/projects')
  return data.data
}

export async function getProject(id: number): Promise<Project> {
  const { data } = await apiClient.get<ResourceResponse<Project>>(`/projects/${id}`)
  return data.data
}

export async function createProject(payload: { name: string; key: string; description?: string; is_restricted?: boolean }): Promise<Project> {
  const { data } = await apiClient.post<ResourceResponse<Project>>('/projects', payload)
  return data.data
}

export async function updateProject(
  id: number,
  payload: Partial<{ name: string; description: string; is_restricted: boolean }>,
): Promise<Project> {
  const { data } = await apiClient.patch<ResourceResponse<Project>>(`/projects/${id}`, payload)
  return data.data
}

export async function deleteProject(id: number): Promise<void> {
  await apiClient.delete(`/projects/${id}`)
}

export async function listProjectMembers(projectId: number): Promise<ProjectMember[]> {
  const { data } = await apiClient.get<ResourceResponse<ProjectMember[]>>(`/projects/${projectId}/members`)
  return data.data
}

export async function addProjectMember(projectId: number, userId: number): Promise<void> {
  await apiClient.post<MessageResponse>(`/projects/${projectId}/members`, { user_id: userId })
}

export async function removeProjectMember(projectId: number, userId: number): Promise<void> {
  await apiClient.delete(`/projects/${projectId}/members/${userId}`)
}

export async function getProjectAnalyticsOverview(projectId: number): Promise<ProjectAnalyticsOverview> {
  const { data } = await apiClient.get<ResourceResponse<ProjectAnalyticsOverview>>(`/projects/${projectId}/analytics/overview`)
  return data.data
}

export async function getProjectVelocity(projectId: number): Promise<VelocityPoint[]> {
  const { data } = await apiClient.get<ResourceResponse<VelocityPoint[]>>(`/projects/${projectId}/analytics/velocity`)
  return data.data
}

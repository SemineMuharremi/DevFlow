import { apiClient } from '@/api/client'
import type { ResourceResponse } from '@/types/api'

export interface GenerateDescriptionResult {
  description: string
}

export interface SuggestPriorityResult {
  priority: string
}

export interface BreakdownSubtasksResult {
  subtasks: Array<{ title: string; description?: string }>
}

export interface ProjectSummaryResult {
  summary: string
}

export interface ProjectRisksResult {
  risks: Array<{ issue_id: number; reason: string }>
}

export async function generateDescription(issueId: number): Promise<GenerateDescriptionResult> {
  const { data } = await apiClient.post<ResourceResponse<GenerateDescriptionResult>>(`/ai/issues/${issueId}/generate-description`)
  return data.data
}

export async function suggestPriority(issueId: number): Promise<SuggestPriorityResult> {
  const { data } = await apiClient.post<ResourceResponse<SuggestPriorityResult>>(`/ai/issues/${issueId}/suggest-priority`)
  return data.data
}

export async function breakdownSubtasks(issueId: number): Promise<BreakdownSubtasksResult> {
  const { data } = await apiClient.post<ResourceResponse<BreakdownSubtasksResult>>(`/ai/issues/${issueId}/breakdown-subtasks`)
  return data.data
}

export async function summarizeProject(projectId: number): Promise<ProjectSummaryResult> {
  const { data } = await apiClient.post<ResourceResponse<ProjectSummaryResult>>(`/ai/projects/${projectId}/summary`)
  return data.data
}

export async function getProjectRisks(projectId: number): Promise<ProjectRisksResult> {
  const { data } = await apiClient.post<ResourceResponse<ProjectRisksResult>>(`/ai/projects/${projectId}/risks`)
  return data.data
}

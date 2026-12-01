import { apiClient } from '@/api/client'
import type { PaginatedResponse, ResourceResponse } from '@/types/api'
import type { AppNotification, Comment } from '@/types/domain'

export async function listNotifications(page = 1): Promise<PaginatedResponse<AppNotification>> {
  const { data } = await apiClient.get<PaginatedResponse<AppNotification>>('/notifications', { params: { page } })
  return data
}

export async function markNotificationRead(id: number): Promise<AppNotification> {
  const { data } = await apiClient.post<ResourceResponse<AppNotification>>(`/notifications/${id}/read`)
  return data.data
}

export async function markAllNotificationsRead(): Promise<void> {
  await apiClient.post('/notifications/read-all')
}

export async function listComments(issueId: number): Promise<Comment[]> {
  const { data } = await apiClient.get<PaginatedResponse<Comment>>(`/issues/${issueId}/comments`)
  return data.data
}

export async function createComment(
  issueId: number,
  payload: { body: string; parent_comment_id?: number; mentioned_user_ids?: number[] },
): Promise<Comment> {
  const { data } = await apiClient.post<ResourceResponse<Comment>>(`/issues/${issueId}/comments`, payload)
  return data.data
}

export async function updateComment(commentId: number, body: string): Promise<Comment> {
  const { data } = await apiClient.patch<ResourceResponse<Comment>>(`/comments/${commentId}`, { body })
  return data.data
}

export async function deleteComment(commentId: number): Promise<void> {
  await apiClient.delete(`/comments/${commentId}`)
}

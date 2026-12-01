import { useMutation, useQueryClient } from '@tanstack/react-query'
import * as collaborationApi from './api'
import { collaborationKeys } from './queries'

export function useMarkNotificationRead() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: collaborationApi.markNotificationRead,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: collaborationKeys.notifications }),
  })
}

export function useMarkAllNotificationsRead() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: collaborationApi.markAllNotificationsRead,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: collaborationKeys.notifications }),
  })
}

export function useCreateComment(issueId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: { body: string; parent_comment_id?: number; mentioned_user_ids?: number[] }) =>
      collaborationApi.createComment(issueId, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: collaborationKeys.comments(issueId) }),
  })
}

export function useUpdateComment(issueId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ commentId, body }: { commentId: number; body: string }) => collaborationApi.updateComment(commentId, body),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: collaborationKeys.comments(issueId) }),
  })
}

export function useDeleteComment(issueId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (commentId: number) => collaborationApi.deleteComment(commentId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: collaborationKeys.comments(issueId) }),
  })
}

import { useQuery } from '@tanstack/react-query'
import * as collaborationApi from './api'
import { collaborationKeys } from './queries'

export function useNotifications() {
  return useQuery({
    queryKey: collaborationKeys.notifications,
    queryFn: () => collaborationApi.listNotifications(),
    refetchInterval: 30_000,
  })
}

export function useComments(issueId: number | null) {
  return useQuery({
    queryKey: collaborationKeys.comments(issueId ?? 0),
    queryFn: () => collaborationApi.listComments(issueId!),
    enabled: issueId !== null,
  })
}

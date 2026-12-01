import { useQuery } from '@tanstack/react-query'
import * as sprintsApi from './api'
import { sprintKeys } from './queries'

export function useSprints(projectId: number | null) {
  return useQuery({
    queryKey: sprintKeys.list(projectId ?? 0),
    queryFn: () => sprintsApi.listSprints(projectId!),
    enabled: projectId !== null,
  })
}

export function useSprint(projectId: number | null, sprintId: number | null) {
  return useQuery({
    queryKey: sprintKeys.detail(projectId ?? 0, sprintId ?? 0),
    queryFn: () => sprintsApi.getSprint(projectId!, sprintId!),
    enabled: projectId !== null && sprintId !== null,
  })
}

export function useBurndown(projectId: number | null, sprintId: number | null) {
  return useQuery({
    queryKey: sprintKeys.burndown(projectId ?? 0, sprintId ?? 0),
    queryFn: () => sprintsApi.getBurndown(projectId!, sprintId!),
    enabled: projectId !== null && sprintId !== null,
  })
}

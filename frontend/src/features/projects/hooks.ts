import { useQuery } from '@tanstack/react-query'
import * as projectsApi from './api'
import { projectKeys } from './queries'

export function useProjects() {
  return useQuery({ queryKey: projectKeys.list(), queryFn: projectsApi.listProjects })
}

export function useProject(id: number | null) {
  return useQuery({
    queryKey: projectKeys.detail(id ?? 0),
    queryFn: () => projectsApi.getProject(id!),
    enabled: id !== null,
  })
}

export function useProjectMembers(id: number | null) {
  return useQuery({
    queryKey: projectKeys.members(id ?? 0),
    queryFn: () => projectsApi.listProjectMembers(id!),
    enabled: id !== null,
  })
}

export function useProjectAnalyticsOverview(id: number | null) {
  return useQuery({
    queryKey: projectKeys.analyticsOverview(id ?? 0),
    queryFn: () => projectsApi.getProjectAnalyticsOverview(id!),
    enabled: id !== null,
  })
}

export function useProjectVelocity(id: number | null) {
  return useQuery({
    queryKey: projectKeys.analyticsVelocity(id ?? 0),
    queryFn: () => projectsApi.getProjectVelocity(id!),
    enabled: id !== null,
  })
}

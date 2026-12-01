import { useMutation, useQueryClient } from '@tanstack/react-query'
import * as projectsApi from './api'
import { projectKeys } from './queries'

export function useCreateProject() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: projectsApi.createProject,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: projectKeys.list() }),
  })
}

export function useUpdateProject(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: Partial<{ name: string; description: string; is_restricted: boolean }>) =>
      projectsApi.updateProject(projectId, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: projectKeys.list() })
      queryClient.invalidateQueries({ queryKey: projectKeys.detail(projectId) })
    },
  })
}

export function useDeleteProject() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: projectsApi.deleteProject,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: projectKeys.list() }),
  })
}

export function useAddProjectMember(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (userId: number) => projectsApi.addProjectMember(projectId, userId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: projectKeys.members(projectId) }),
  })
}

export function useRemoveProjectMember(projectId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (userId: number) => projectsApi.removeProjectMember(projectId, userId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: projectKeys.members(projectId) }),
  })
}

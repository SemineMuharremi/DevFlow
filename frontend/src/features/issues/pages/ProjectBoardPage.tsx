import { DndContext, type DragEndEvent, PointerSensor, useSensor, useSensors } from '@dnd-kit/core'
import { useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { Skeleton } from '@/components/ui/skeleton'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { useProject } from '@/features/projects/hooks'
import { ProjectTabs } from '@/features/projects/components/ProjectTabs'
import { CreateIssueDialog } from '../components/CreateIssueDialog'
import { KanbanColumn } from '../components/KanbanColumn'
import { useIssues, useStatuses } from '../hooks'
import { useUpdateIssue } from '../mutations'
import { issueKeys } from '../queries'
import type { Issue, IssueStatus } from '@/types/domain'
import type { PaginatedResponse } from '@/types/api'

export function ProjectBoardPage() {
  const { projectId } = useParams()
  const id = Number(projectId)
  const queryClient = useQueryClient()
  const { activeOrganization } = useActiveOrganization()

  const { data: project } = useProject(id)
  const { data: statuses, isLoading: statusesLoading } = useStatuses(activeOrganization?.id ?? null)
  const { data: issuesResponse, isLoading: issuesLoading } = useIssues(id, {})
  const updateIssue = useUpdateIssue(id)

  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 4 } }))

  const issues = issuesResponse?.data ?? []
  const queryKey = issueKeys.list(id, {})

  function handleDragEnd(event: DragEndEvent) {
    const { active, over } = event
    if (!over) return

    const issueId = Number(active.id)
    const targetStatusId = Number(over.id)
    const issue = issues.find((i) => i.id === issueId)
    if (!issue || issue.status?.id === targetStatusId) return

    const targetStatus = statuses?.find((s) => s.id === targetStatusId)
    if (!targetStatus) return

    queryClient.setQueryData<PaginatedResponse<Issue>>(queryKey, (current) => {
      if (!current) return current
      return {
        ...current,
        data: current.data.map((i) => (i.id === issueId ? { ...i, status: targetStatus } : i)),
      }
    })

    updateIssue.mutate(
      { issueId, payload: { status_id: targetStatusId } },
      {
        onError: () => {
          queryClient.invalidateQueries({ queryKey })
        },
      },
    )
  }

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold">{project?.name}</h1>
        </div>
        <CreateIssueDialog projectId={id} defaultStatusId={statuses?.[0]?.id} />
      </div>
      <ProjectTabs />

      {(statusesLoading || issuesLoading) && (
        <div className="flex gap-3">
          {Array.from({ length: 4 }).map((_, i) => (
            <Skeleton key={i} className="h-96 w-72" />
          ))}
        </div>
      )}

      {statuses && (
        <DndContext sensors={sensors} onDragEnd={handleDragEnd}>
          <div className="flex gap-3 overflow-x-auto pb-4">
            {statuses
              .slice()
              .sort((a: IssueStatus, b: IssueStatus) => a.position - b.position)
              .map((status) => (
                <KanbanColumn key={status.id} status={status} issues={issues.filter((i) => i.status?.id === status.id)} />
              ))}
          </div>
        </DndContext>
      )}
    </div>
  )
}

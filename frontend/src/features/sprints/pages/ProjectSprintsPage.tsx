import { Link, useParams } from 'react-router-dom'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { ProjectTabs } from '@/features/projects/components/ProjectTabs'
import { useProject } from '@/features/projects/hooks'
import { roleAtLeast } from '@/types/api'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { CreateSprintDialog } from '../components/CreateSprintDialog'
import { useSprints } from '../hooks'
import { useStartSprint } from '../mutations'

const STATUS_VARIANT = { planned: 'secondary', active: 'success', completed: 'outline' } as const

export function ProjectSprintsPage() {
  const { projectId } = useParams()
  const id = Number(projectId)
  const { data: project } = useProject(id)
  const { data: sprints, isLoading } = useSprints(id)
  const { activeOrganization } = useActiveOrganization()
  const startSprint = useStartSprint(id)

  const canManage = roleAtLeast(activeOrganization?.my_role, 'project_manager')
  const hasActiveSprint = sprints?.some((s) => s.status === 'active')

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h1 className="text-xl font-semibold">{project?.name}</h1>
        {canManage && <CreateSprintDialog projectId={id} />}
      </div>
      <ProjectTabs />

      {isLoading && (
        <div className="space-y-2">
          {Array.from({ length: 3 }).map((_, i) => (
            <Skeleton key={i} className="h-20" />
          ))}
        </div>
      )}

      {!isLoading && sprints?.length === 0 && (
        <div className="rounded-lg border border-dashed p-12 text-center text-sm text-muted-foreground">No sprints yet.</div>
      )}

      <div className="grid gap-3 sm:grid-cols-2">
        {sprints?.map((sprint) => (
          <Card key={sprint.id}>
            <CardHeader className="flex items-center justify-between">
              <CardTitle className="text-base">
                <Link to={`/projects/${id}/sprints/${sprint.id}`} className="hover:underline">
                  {sprint.name}
                </Link>
              </CardTitle>
              <Badge variant={STATUS_VARIANT[sprint.status]} className="capitalize">
                {sprint.status}
              </Badge>
            </CardHeader>
            <CardContent className="space-y-2">
              <p className="text-sm text-muted-foreground">
                {sprint.starts_on} → {sprint.ends_on}
              </p>
              {sprint.goal && <p className="text-sm">{sprint.goal}</p>}
              {canManage && sprint.status === 'planned' && (
                <Button size="sm" disabled={hasActiveSprint || startSprint.isPending} onClick={() => startSprint.mutate(sprint.id)}>
                  Start sprint
                </Button>
              )}
            </CardContent>
          </Card>
        ))}
      </div>
    </div>
  )
}

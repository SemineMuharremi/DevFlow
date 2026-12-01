import { AlertTriangle } from 'lucide-react'
import { useParams } from 'react-router-dom'
import { Bar, BarChart, CartesianGrid, Cell, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { STATUS_CATEGORY_COLORS, colorForIndex } from '@/lib/chartColors'
import { ProjectTabs } from '../components/ProjectTabs'
import { useProject, useProjectAnalyticsOverview, useProjectMembers } from '../hooks'

export function ProjectDetailPage() {
  const { projectId } = useParams()
  const id = Number(projectId)

  const { data: project } = useProject(id)
  const { data: overview, isLoading } = useProjectAnalyticsOverview(id)
  const { data: members } = useProjectMembers(id)

  const memberName = (userId: number) => members?.find((m) => m.id === userId)?.name ?? `User ${userId}`

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-xl font-semibold">{project?.name}</h1>
        {project?.description && <p className="text-sm text-muted-foreground">{project.description}</p>}
      </div>
      <ProjectTabs />

      {isLoading && (
        <div className="grid gap-4 md:grid-cols-2">
          <Skeleton className="h-64" />
          <Skeleton className="h-64" />
        </div>
      )}

      {overview && (
        <div className="grid gap-4 md:grid-cols-3">
          <Card className="md:col-span-1">
            <CardHeader>
              <CardTitle className="text-sm font-medium text-muted-foreground">Overdue issues</CardTitle>
            </CardHeader>
            <CardContent className="flex items-center gap-2">
              <AlertTriangle className={overview.overdue_count > 0 ? 'size-5 text-warning' : 'size-5 text-muted-foreground'} />
              <span className="text-3xl font-semibold">{overview.overdue_count}</span>
            </CardContent>
          </Card>

          <Card className="md:col-span-2">
            <CardHeader>
              <CardTitle className="text-sm font-medium text-muted-foreground">Status breakdown</CardTitle>
            </CardHeader>
            <CardContent>
              {overview.status_breakdown.length === 0 ? (
                <p className="py-8 text-center text-sm text-muted-foreground">No issues yet.</p>
              ) : (
                <ResponsiveContainer width="100%" height={200}>
                  <PieChart>
                    <Pie data={overview.status_breakdown} dataKey="count" nameKey="name" innerRadius={50} outerRadius={80} paddingAngle={2}>
                      {overview.status_breakdown.map((entry, index) => (
                        <Cell key={entry.status_id} fill={STATUS_CATEGORY_COLORS[entry.category] ?? colorForIndex(index)} />
                      ))}
                    </Pie>
                    <Tooltip />
                  </PieChart>
                </ResponsiveContainer>
              )}
              <div className="mt-2 flex flex-wrap gap-2">
                {overview.status_breakdown.map((entry) => (
                  <Badge key={entry.status_id} variant="outline" className="gap-1.5">
                    <span className="size-2 rounded-full" style={{ background: STATUS_CATEGORY_COLORS[entry.category] }} />
                    {entry.name} ({entry.count})
                  </Badge>
                ))}
              </div>
            </CardContent>
          </Card>

          <Card className="md:col-span-3">
            <CardHeader>
              <CardTitle className="text-sm font-medium text-muted-foreground">Workload by assignee</CardTitle>
            </CardHeader>
            <CardContent>
              {overview.workload.length === 0 ? (
                <p className="py-8 text-center text-sm text-muted-foreground">No issues assigned yet.</p>
              ) : (
                <ResponsiveContainer width="100%" height={220}>
                  <BarChart data={overview.workload.map((w) => ({ ...w, name: memberName(w.assignee_id) }))}>
                    <CartesianGrid strokeDasharray="3 3" vertical={false} />
                    <XAxis dataKey="name" tick={{ fontSize: 12 }} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 12 }} />
                    <Tooltip />
                    <Bar dataKey="issue_count" name="Issues" fill={colorForIndex(0)} radius={4} />
                  </BarChart>
                </ResponsiveContainer>
              )}
            </CardContent>
          </Card>
        </div>
      )}
    </div>
  )
}

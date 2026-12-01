import { useQueries } from '@tanstack/react-query'
import { formatDistanceToNow } from 'date-fns'
import { AlertTriangle, CalendarClock, FolderKanban } from 'lucide-react'
import { Link } from 'react-router-dom'
import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { useAuth } from '@/features/auth/useAuth'
import * as issuesApi from '@/features/issues/api'
import { useOrganizationActivity, useOrganizationAnalytics } from '@/features/organizations/hooks'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { useProjects } from '@/features/projects/hooks'
import * as projectsApi from '@/features/projects/api'
import { STATUS_CATEGORY_COLORS, colorForIndex } from '@/lib/chartColors'

export function DashboardPage() {
  const { user } = useAuth()
  const { activeOrganization } = useActiveOrganization()
  const { data: projects, isLoading: projectsLoading } = useProjects()
  const { data: overview } = useOrganizationAnalytics(activeOrganization?.id ?? null)
  const { data: activity } = useOrganizationActivity(activeOrganization?.id ?? null)

  const overviewQueries = useQueries({
    queries: (projects ?? []).map((project) => ({
      queryKey: ['projects', project.id, 'analytics', 'overview'],
      queryFn: () => projectsApi.getProjectAnalyticsOverview(project.id),
      enabled: !!projects,
    })),
  })

  const upcomingQueries = useQueries({
    queries: (projects ?? []).map((project) => ({
      queryKey: ['projects', project.id, 'issues', { sort: 'due_date' }],
      queryFn: () => issuesApi.listIssues(project.id, { sort: 'due_date', per_page: 10 }),
      enabled: !!projects,
    })),
  })

  const totalOverdue = overviewQueries.reduce((sum, q) => sum + (q.data?.overdue_count ?? 0), 0)

  const upcomingDeadlines = upcomingQueries
    .flatMap((q) => q.data?.data ?? [])
    .filter((issue) => issue.due_date && issue.status?.category !== 'done' && issue.status?.category !== 'cancelled')
    .sort((a, b) => (a.due_date! < b.due_date! ? -1 : 1))
    .slice(0, 6)

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-xl font-semibold">Welcome back, {user?.name}</h1>
        <p className="text-sm text-muted-foreground">{activeOrganization?.name}</p>
      </div>

      <div className="grid gap-4 md:grid-cols-3">
        <Card>
          <CardHeader className="flex items-center justify-between pb-2">
            <CardTitle className="text-sm font-medium text-muted-foreground">Active projects</CardTitle>
            <FolderKanban className="size-4 text-muted-foreground" />
          </CardHeader>
          <CardContent className="text-3xl font-semibold">{projectsLoading ? <Skeleton className="h-8 w-10" /> : projects?.length ?? 0}</CardContent>
        </Card>
        <Card>
          <CardHeader className="flex items-center justify-between pb-2">
            <CardTitle className="text-sm font-medium text-muted-foreground">Overdue issues</CardTitle>
            <AlertTriangle className={totalOverdue > 0 ? 'size-4 text-warning' : 'size-4 text-muted-foreground'} />
          </CardHeader>
          <CardContent className="text-3xl font-semibold">{totalOverdue}</CardContent>
        </Card>
        <Card>
          <CardHeader className="flex items-center justify-between pb-2">
            <CardTitle className="text-sm font-medium text-muted-foreground">Upcoming deadlines</CardTitle>
            <CalendarClock className="size-4 text-muted-foreground" />
          </CardHeader>
          <CardContent className="text-3xl font-semibold">{upcomingDeadlines.length}</CardContent>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">Issue status breakdown (org-wide)</CardTitle>
          </CardHeader>
          <CardContent>
            {!overview || overview.status_breakdown.length === 0 ? (
              <p className="py-10 text-center text-sm text-muted-foreground">No issues yet.</p>
            ) : (
              <ResponsiveContainer width="100%" height={220}>
                <PieChart>
                  <Pie data={overview.status_breakdown} dataKey="count" nameKey="category" innerRadius={55} outerRadius={85} paddingAngle={2}>
                    {overview.status_breakdown.map((entry, index) => (
                      <Cell key={entry.category} fill={STATUS_CATEGORY_COLORS[entry.category] ?? colorForIndex(index)} />
                    ))}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">Upcoming deadlines</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            {upcomingDeadlines.length === 0 && <p className="py-10 text-center text-sm text-muted-foreground">Nothing due soon.</p>}
            {upcomingDeadlines.map((issue) => (
              <Link
                key={issue.id}
                to={`/projects/${issue.project_id}/issues/${issue.id}`}
                className="flex items-center justify-between rounded-md px-2 py-1.5 text-sm hover:bg-accent"
              >
                <span className="truncate">{issue.code} — {issue.title}</span>
                <Badge variant="outline">{issue.due_date}</Badge>
              </Link>
            ))}
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="text-sm font-medium text-muted-foreground">Recent activity</CardTitle>
        </CardHeader>
        <CardContent className="space-y-2">
          {activity?.length === 0 && <p className="text-sm text-muted-foreground">No activity yet.</p>}
          {activity?.map((entry) => (
            <div key={entry.id} className="flex items-center justify-between text-sm">
              <span>
                <span className="font-medium">{entry.action}</span>{' '}
                <span className="text-muted-foreground">on {entry.subject_type} #{entry.subject_id}</span>
              </span>
              <span className="text-xs text-muted-foreground">{formatDistanceToNow(new Date(entry.created_at), { addSuffix: true })}</span>
            </div>
          ))}
        </CardContent>
      </Card>

      <div>
        <h2 className="mb-2 text-sm font-medium text-muted-foreground">Projects</h2>
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {projects?.map((project) => (
            <Link key={project.id} to={`/projects/${project.id}`}>
              <Card className="transition-colors hover:border-primary/50">
                <CardHeader>
                  <CardTitle className="text-base">{project.name}</CardTitle>
                </CardHeader>
              </Card>
            </Link>
          ))}
        </div>
      </div>
    </div>
  )
}

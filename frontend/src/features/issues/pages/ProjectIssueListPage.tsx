import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { useProject } from '@/features/projects/hooks'
import { ProjectTabs } from '@/features/projects/components/ProjectTabs'
import { CreateIssueDialog } from '../components/CreateIssueDialog'
import { IssueTypeIcon, LabelPill, PriorityBadge, StatusBadge } from '../components/IssueBadges'
import { useIssues, usePriorities, useStatuses } from '../hooks'
import type { IssueFilters } from '../api'

const SORT_OPTIONS = [
  { value: '', label: 'Default' },
  { value: 'due_date', label: 'Due date ↑' },
  { value: '-due_date', label: 'Due date ↓' },
  { value: '-created_at', label: 'Newest first' },
  { value: 'number', label: 'Issue number' },
]

export function ProjectIssueListPage() {
  const { projectId } = useParams()
  const id = Number(projectId)
  const { activeOrganization } = useActiveOrganization()
  const { data: project } = useProject(id)
  const { data: statuses } = useStatuses(activeOrganization?.id ?? null)
  const { data: priorities } = usePriorities(activeOrganization?.id ?? null)

  const [filters, setFilters] = useState<IssueFilters>({})
  const { data: issuesResponse, isLoading } = useIssues(id, filters)
  const issues = issuesResponse?.data ?? []

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h1 className="text-xl font-semibold">{project?.name}</h1>
        <CreateIssueDialog projectId={id} defaultStatusId={statuses?.[0]?.id} />
      </div>
      <ProjectTabs />

      <div className="flex flex-wrap gap-2">
        <Select
          value={filters.status_id ? String(filters.status_id) : 'all'}
          onValueChange={(v) => setFilters((f) => ({ ...f, status_id: v === 'all' ? undefined : Number(v) }))}
        >
          <SelectTrigger className="w-40"><SelectValue placeholder="Status" /></SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All statuses</SelectItem>
            {statuses?.map((s) => (
              <SelectItem key={s.id} value={String(s.id)}>{s.name}</SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filters.priority_id ? String(filters.priority_id) : 'all'}
          onValueChange={(v) => setFilters((f) => ({ ...f, priority_id: v === 'all' ? undefined : Number(v) }))}
        >
          <SelectTrigger className="w-40"><SelectValue placeholder="Priority" /></SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All priorities</SelectItem>
            {priorities?.map((p) => (
              <SelectItem key={p.id} value={String(p.id)}>{p.name}</SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filters.type ?? 'all'}
          onValueChange={(v) => setFilters((f) => ({ ...f, type: v === 'all' ? undefined : v }))}
        >
          <SelectTrigger className="w-32"><SelectValue placeholder="Type" /></SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All types</SelectItem>
            {['task', 'bug', 'story', 'epic'].map((t) => (
              <SelectItem key={t} value={t} className="capitalize">{t}</SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select value={filters.sort ?? ''} onValueChange={(v) => setFilters((f) => ({ ...f, sort: v || undefined }))}>
          <SelectTrigger className="w-40"><SelectValue placeholder="Sort" /></SelectTrigger>
          <SelectContent>
            {SORT_OPTIONS.map((o) => (
              <SelectItem key={o.value} value={o.value || 'default'}>{o.label}</SelectItem>
            ))}
          </SelectContent>
        </Select>
      </div>

      {isLoading && (
        <div className="space-y-2">
          {Array.from({ length: 5 }).map((_, i) => (
            <Skeleton key={i} className="h-12" />
          ))}
        </div>
      )}

      {!isLoading && issues.length === 0 && (
        <div className="rounded-lg border border-dashed p-12 text-center text-sm text-muted-foreground">No issues match these filters.</div>
      )}

      {!isLoading && issues.length > 0 && (
        <div className="divide-y rounded-lg border">
          {issues.map((issue) => (
            <Link
              key={issue.id}
              to={`/projects/${id}/issues/${issue.id}`}
              className="flex items-center gap-3 px-4 py-3 text-sm hover:bg-accent"
            >
              <IssueTypeIcon type={issue.type} className="size-4 shrink-0 text-muted-foreground" />
              <span className="w-20 shrink-0 text-muted-foreground">{issue.code}</span>
              <span className="flex-1 truncate font-medium">{issue.title}</span>
              <div className="flex shrink-0 items-center gap-2">
                {issue.labels.map((label) => (
                  <LabelPill key={label.id} name={label.name} color={label.color} />
                ))}
                <PriorityBadge priority={issue.priority} />
                <StatusBadge status={issue.status} />
                {issue.due_date && <span className="text-xs text-muted-foreground">{issue.due_date}</span>}
              </div>
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}

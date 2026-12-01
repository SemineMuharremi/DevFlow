import { formatDistanceToNow } from 'date-fns'
import { Trash2 } from 'lucide-react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { Textarea } from '@/components/ui/textarea'
import { AiAssistantPanel } from '@/features/ai/components/AiAssistantPanel'
import { CommentThread } from '@/features/collaboration/components/CommentThread'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { useProjectMembers } from '@/features/projects/hooks'
import { IssueTypeIcon, LabelPill, StatusBadge } from '../components/IssueBadges'
import { DependenciesSection } from '../components/DependenciesSection'
import { useIssue, useIssueActivity, useIssues, usePriorities, useStatuses } from '../hooks'
import { useCreateIssue, useDeleteIssue, useUpdateIssue } from '../mutations'

export function IssueDetailPage() {
  const { projectId, issueId } = useParams()
  const navigate = useNavigate()
  const pId = Number(projectId)
  const iId = Number(issueId)

  const { activeOrganization } = useActiveOrganization()
  const { data: issue, isLoading } = useIssue(pId, iId)
  const { data: statuses } = useStatuses(activeOrganization?.id ?? null)
  const { data: priorities } = usePriorities(activeOrganization?.id ?? null)
  const { data: members } = useProjectMembers(pId)
  const { data: activity } = useIssueActivity(pId, iId)
  const { data: subtasksResponse } = useIssues(pId, { parent_issue_id: iId })

  const updateIssue = useUpdateIssue(pId)
  const deleteIssue = useDeleteIssue(pId)
  const createIssue = useCreateIssue(pId)

  if (isLoading || !issue) {
    return <Skeleton className="h-96" />
  }

  const subtasks = subtasksResponse?.data ?? []

  return (
    <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
      <div className="space-y-6">
        <div>
          <Link to={`/projects/${pId}/issues`} className="text-sm text-muted-foreground hover:underline">
            ← Back to issues
          </Link>
          <div className="mt-2 flex items-start justify-between gap-2">
            <div className="flex items-center gap-2">
              <IssueTypeIcon type={issue.type} className="size-5 text-muted-foreground" />
              <span className="text-sm text-muted-foreground">{issue.code}</span>
            </div>
            <Button
              variant="ghost"
              size="icon"
              onClick={() => {
                if (confirm('Delete this issue? This can be recovered by an administrator.')) {
                  deleteIssue.mutate(issue.id, { onSuccess: () => navigate(`/projects/${pId}/issues`) })
                }
              }}
            >
              <Trash2 className="size-4 text-muted-foreground" />
            </Button>
          </div>
          <Input
            defaultValue={issue.title}
            className="mt-1 border-none p-0 text-xl font-semibold shadow-none focus-visible:ring-0"
            onBlur={(e) => {
              if (e.target.value !== issue.title && e.target.value.trim()) {
                updateIssue.mutate({ issueId: issue.id, payload: { title: e.target.value } })
              }
            }}
          />
        </div>

        <Card>
          <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">Description</CardTitle>
          </CardHeader>
          <CardContent>
            <Textarea
              defaultValue={issue.description ?? ''}
              rows={5}
              placeholder="Add a description…"
              onBlur={(e) => {
                if (e.target.value !== (issue.description ?? '')) {
                  updateIssue.mutate({ issueId: issue.id, payload: { description: e.target.value } })
                }
              }}
            />
          </CardContent>
        </Card>

        <AiAssistantPanel projectId={pId} issue={issue} priorities={priorities ?? []} />

        <Card>
          <CardHeader className="flex items-center justify-between">
            <CardTitle className="text-sm font-medium text-muted-foreground">Subtasks</CardTitle>
            <Button
              size="sm"
              variant="outline"
              onClick={() => {
                const title = prompt('Subtask title')
                if (title?.trim()) {
                  createIssue.mutate({ title, type: 'task', status_id: statuses?.[0]?.id ?? issue.status?.id ?? 0, parent_issue_id: issue.id })
                }
              }}
            >
              Add subtask
            </Button>
          </CardHeader>
          <CardContent className="space-y-1.5">
            {subtasks.length === 0 && <p className="text-sm text-muted-foreground">No subtasks.</p>}
            {subtasks.map((subtask) => (
              <Link
                key={subtask.id}
                to={`/projects/${pId}/issues/${subtask.id}`}
                className="flex items-center justify-between gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-accent"
              >
                <span className="truncate">{subtask.title}</span>
                <StatusBadge status={subtask.status} />
              </Link>
            ))}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">Dependencies</CardTitle>
          </CardHeader>
          <CardContent>
            <DependenciesSection projectId={pId} issue={issue} />
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">Comments</CardTitle>
          </CardHeader>
          <CardContent>
            <CommentThread issueId={issue.id} members={members ?? []} myRole={activeOrganization?.my_role} />
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">Activity</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            {activity?.length === 0 && <p className="text-sm text-muted-foreground">No activity yet.</p>}
            {activity?.map((entry) => (
              <div key={entry.id} className="text-xs text-muted-foreground">
                <span className="font-medium text-foreground">{entry.action}</span>{' '}
                {formatDistanceToNow(new Date(entry.created_at), { addSuffix: true })}
              </div>
            ))}
          </CardContent>
        </Card>
      </div>

      <div className="space-y-4">
        <Card>
          <CardContent className="space-y-4 pt-6">
            <div>
              <p className="mb-1 text-xs font-medium text-muted-foreground">Status</p>
              <Select
                value={String(issue.status?.id ?? '')}
                onValueChange={(v) => updateIssue.mutate({ issueId: issue.id, payload: { status_id: Number(v) } })}
              >
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {statuses?.map((s) => (
                    <SelectItem key={s.id} value={String(s.id)}>
                      {s.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div>
              <p className="mb-1 text-xs font-medium text-muted-foreground">Priority</p>
              <Select
                value={issue.priority ? String(issue.priority.id) : 'none'}
                onValueChange={(v) => updateIssue.mutate({ issueId: issue.id, payload: { priority_id: v === 'none' ? undefined : Number(v) } })}
              >
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="none">No priority</SelectItem>
                  {priorities?.map((p) => (
                    <SelectItem key={p.id} value={String(p.id)}>
                      {p.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div>
              <p className="mb-1 text-xs font-medium text-muted-foreground">Assignee</p>
              <Select
                value={issue.assignee_id ? String(issue.assignee_id) : 'unassigned'}
                onValueChange={(v) => updateIssue.mutate({ issueId: issue.id, payload: { assignee_id: v === 'unassigned' ? undefined : Number(v) } })}
              >
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="unassigned">Unassigned</SelectItem>
                  {members?.map((m) => (
                    <SelectItem key={m.id} value={String(m.id)}>
                      {m.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div>
              <p className="mb-1 text-xs font-medium text-muted-foreground">Due date</p>
              <Input
                type="date"
                defaultValue={issue.due_date ?? ''}
                onBlur={(e) => updateIssue.mutate({ issueId: issue.id, payload: { due_date: e.target.value || undefined } })}
              />
            </div>

            <div>
              <p className="mb-1 text-xs font-medium text-muted-foreground">Estimate (points)</p>
              <Input
                type="number"
                min={0}
                defaultValue={issue.estimate_points ?? ''}
                onBlur={(e) =>
                  updateIssue.mutate({
                    issueId: issue.id,
                    payload: { estimate_points: e.target.value ? Number(e.target.value) : undefined },
                  })
                }
              />
            </div>

            {issue.labels.length > 0 && (
              <div>
                <p className="mb-1 text-xs font-medium text-muted-foreground">Labels</p>
                <div className="flex flex-wrap gap-1">
                  {issue.labels.map((label) => (
                    <LabelPill key={label.id} name={label.name} color={label.color} />
                  ))}
                </div>
              </div>
            )}

            {issue.parent_issue_id && (
              <div>
                <p className="mb-1 text-xs font-medium text-muted-foreground">Parent</p>
                <Link to={`/projects/${pId}/issues/${issue.parent_issue_id}`} className="text-sm hover:underline">
                  View parent issue
                </Link>
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  )
}

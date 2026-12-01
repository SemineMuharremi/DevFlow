import { useParams } from 'react-router-dom'
import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { useState } from 'react'
import { roleAtLeast } from '@/types/api'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { useIssues } from '@/features/issues/hooks'
import { StatusBadge } from '@/features/issues/components/IssueBadges'
import { useBurndown, useSprint } from '../hooks'
import { useAddIssueToSprint, useCloseSprint, useRemoveIssueFromSprint, useStartSprint } from '../mutations'

export function SprintDetailPage() {
  const { projectId, sprintId } = useParams()
  const pId = Number(projectId)
  const sId = Number(sprintId)
  const { activeOrganization } = useActiveOrganization()

  const { data: sprint, isLoading } = useSprint(pId, sId)
  const { data: burndown } = useBurndown(pId, sId)
  const { data: allIssuesResponse } = useIssues(pId, {})

  const startSprint = useStartSprint(pId)
  const closeSprint = useCloseSprint(pId)
  const addIssue = useAddIssueToSprint(pId, sId)
  const removeIssue = useRemoveIssueFromSprint(pId, sId)
  const [selectedToAdd, setSelectedToAdd] = useState('')

  const canManage = roleAtLeast(activeOrganization?.my_role, 'project_manager')

  if (isLoading || !sprint) return <Skeleton className="h-96" />

  const allIssues = allIssuesResponse?.data ?? []
  const sprintIssueIds = new Set(burndown?.issues.map((i) => i.issue_id) ?? [])
  const sprintIssues = burndown?.issues.map((bi) => ({
    ...bi,
    issue: allIssues.find((i) => i.id === bi.issue_id),
  })) ?? []
  const availableToAdd = allIssues.filter((i) => !sprintIssueIds.has(i.id))

  const totalPoints = sprintIssues.reduce((sum, i) => sum + (i.estimate_points ?? 0), 0)
  const completedPoints = sprintIssues.filter((i) => i.status_category === 'done').reduce((sum, i) => sum + (i.estimate_points ?? 0), 0)

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold">{sprint.name}</h1>
          <p className="text-sm text-muted-foreground">{sprint.starts_on} → {sprint.ends_on}</p>
        </div>
        <div className="flex items-center gap-2">
          <Badge variant={sprint.status === 'active' ? 'success' : 'secondary'} className="capitalize">
            {sprint.status}
          </Badge>
          {canManage && sprint.status === 'planned' && <Button onClick={() => startSprint.mutate(sprint.id)}>Start sprint</Button>}
          {canManage && sprint.status === 'active' && (
            <Button
              variant="destructive"
              onClick={() => confirm('Close this sprint? This writes a permanent snapshot.') && closeSprint.mutate(sprint.id)}
            >
              Close sprint
            </Button>
          )}
        </div>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="text-sm font-medium text-muted-foreground">
            Points completed ({completedPoints} / {totalPoints}) — {burndown?.source === 'snapshot' ? 'final snapshot' : 'live'}
          </CardTitle>
        </CardHeader>
        <CardContent>
          {sprintIssues.length === 0 ? (
            <p className="py-8 text-center text-sm text-muted-foreground">No issues in this sprint yet.</p>
          ) : (
            <ResponsiveContainer width="100%" height={200}>
              <BarChart data={[{ name: 'Points', completed: completedPoints, remaining: Math.max(totalPoints - completedPoints, 0) }]} layout="vertical">
                <CartesianGrid strokeDasharray="3 3" horizontal={false} />
                <XAxis type="number" />
                <YAxis type="category" dataKey="name" hide />
                <Tooltip />
                <Legend />
                <Bar dataKey="completed" stackId="a" fill="#10b981" name="Completed" radius={4} />
                <Bar dataKey="remaining" stackId="a" fill="#64748b" name="Remaining" radius={4} />
              </BarChart>
            </ResponsiveContainer>
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-sm font-medium text-muted-foreground">Issues</CardTitle>
        </CardHeader>
        <CardContent className="space-y-2">
          {sprintIssues.map((si) => (
            <div key={si.issue_id} className="flex items-center justify-between text-sm">
              <span>{si.issue ? `${si.issue.code} — ${si.issue.title}` : `Issue #${si.issue_id}`}</span>
              <div className="flex items-center gap-2">
                {si.issue && <StatusBadge status={si.issue.status} />}
                {canManage && sprint.status !== 'completed' && (
                  <Button variant="ghost" size="sm" onClick={() => removeIssue.mutate(si.issue_id)}>
                    Remove
                  </Button>
                )}
              </div>
            </div>
          ))}

          {canManage && sprint.status !== 'completed' && availableToAdd.length > 0 && (
            <div className="flex flex-col gap-2 pt-2 sm:flex-row">
              <Select value={selectedToAdd} onValueChange={setSelectedToAdd}>
                <SelectTrigger className="flex-1">
                  <SelectValue placeholder="Add an issue to this sprint…" />
                </SelectTrigger>
                <SelectContent>
                  {availableToAdd.map((i) => (
                    <SelectItem key={i.id} value={String(i.id)}>
                      {i.code} — {i.title}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
              <Button
                size="sm"
                disabled={!selectedToAdd}
                onClick={() => {
                  addIssue.mutate(Number(selectedToAdd))
                  setSelectedToAdd('')
                }}
              >
                Add
              </Button>
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  )
}

import { useState } from 'react'
import { Link } from 'react-router-dom'
import { apiErrorMessage } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import type { Issue } from '@/types/domain'
import { useIssueDependencies, useIssues } from '../hooks'
import { useAddDependency, useRemoveDependency } from '../mutations'

export function DependenciesSection({ projectId, issue }: { projectId: number; issue: Issue }) {
  const { data: dependencies } = useIssueDependencies(projectId, issue.id)
  const { data: allIssuesResponse } = useIssues(projectId, {})
  const addDependency = useAddDependency(projectId, issue.id)
  const removeDependency = useRemoveDependency(projectId, issue.id)
  const [selectedId, setSelectedId] = useState<string>('')
  const [type, setType] = useState<'blocks' | 'relates_to'>('blocks')

  const otherIssues = (allIssuesResponse?.data ?? []).filter((i) => i.id !== issue.id)

  return (
    <div className="space-y-3">
      {addDependency.isError && (
        <Alert variant="destructive">
          <AlertDescription>{apiErrorMessage(addDependency.error)}</AlertDescription>
        </Alert>
      )}

      {dependencies && (dependencies.outgoing.length > 0 || dependencies.incoming.length > 0) && (
        <div className="space-y-1.5">
          {dependencies.outgoing.map((dep) => (
            <div key={`out-${dep.id}`} className="flex items-center justify-between text-sm">
              <span>
                <span className="text-muted-foreground">{dep.type === 'blocks' ? 'Blocked by' : 'Relates to'}</span>{' '}
                <Link to={`/projects/${projectId}/issues/${dep.issue.id}`} className="hover:underline">
                  {dep.issue.code} — {dep.issue.title}
                </Link>
              </span>
              <Button variant="ghost" size="sm" onClick={() => removeDependency.mutate(dep.id)}>
                Remove
              </Button>
            </div>
          ))}
          {dependencies.incoming.map((dep) => (
            <div key={`in-${dep.id}`} className="flex items-center justify-between text-sm">
              <span>
                <span className="text-muted-foreground">{dep.type === 'blocks' ? 'Blocks' : 'Related from'}</span>{' '}
                <Link to={`/projects/${projectId}/issues/${dep.issue.id}`} className="hover:underline">
                  {dep.issue.code} — {dep.issue.title}
                </Link>
              </span>
            </div>
          ))}
        </div>
      )}

      <div className="flex flex-col gap-2 sm:flex-row">
        <Select value={selectedId} onValueChange={setSelectedId}>
          <SelectTrigger className="flex-1">
            <SelectValue placeholder="Select an issue…" />
          </SelectTrigger>
          <SelectContent>
            {otherIssues.map((i: Issue) => (
              <SelectItem key={i.id} value={String(i.id)}>
                {i.code} — {i.title}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <Select value={type} onValueChange={(v) => setType(v as 'blocks' | 'relates_to')}>
          <SelectTrigger className="w-full sm:w-32">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="blocks">Blocked by</SelectItem>
            <SelectItem value="relates_to">Relates to</SelectItem>
          </SelectContent>
        </Select>
        <Button
          size="sm"
          disabled={!selectedId || addDependency.isPending}
          onClick={() => {
            addDependency.mutate({ depends_on_issue_id: Number(selectedId), type })
            setSelectedId('')
          }}
        >
          Add
        </Button>
      </div>
    </div>
  )
}

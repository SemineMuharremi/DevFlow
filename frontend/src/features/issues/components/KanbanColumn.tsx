import { useDroppable } from '@dnd-kit/core'
import { Badge } from '@/components/ui/badge'
import { STATUS_CATEGORY_COLORS } from '@/lib/chartColors'
import type { Issue, IssueStatus } from '@/types/domain'
import { KanbanCard } from './KanbanCard'

export function KanbanColumn({ status, issues }: { status: IssueStatus; issues: Issue[] }) {
  const { setNodeRef, isOver } = useDroppable({ id: status.id })

  return (
    <div className="flex w-72 shrink-0 flex-col gap-2">
      <div className="flex items-center gap-2 px-1">
        <span className="size-2 rounded-full" style={{ background: STATUS_CATEGORY_COLORS[status.category] }} />
        <h3 className="text-sm font-medium">{status.name}</h3>
        <Badge variant="secondary">{issues.length}</Badge>
      </div>
      <div
        ref={setNodeRef}
        className={`flex min-h-24 flex-1 flex-col gap-2 rounded-lg border bg-muted/30 p-2 transition-colors ${isOver ? 'border-primary bg-primary/5' : ''}`}
      >
        {issues.map((issue) => (
          <KanbanCard key={issue.id} issue={issue} />
        ))}
        {issues.length === 0 && <p className="p-4 text-center text-xs text-muted-foreground">No issues</p>}
      </div>
    </div>
  )
}

import { useDraggable } from '@dnd-kit/core'
import { CSS } from '@dnd-kit/utilities'
import { Link, useParams } from 'react-router-dom'
import { Card, CardContent } from '@/components/ui/card'
import type { Issue } from '@/types/domain'
import { IssueTypeIcon, LabelPill, PriorityBadge } from './IssueBadges'

export function KanbanCard({ issue }: { issue: Issue }) {
  const { projectId } = useParams()
  const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({ id: issue.id })

  return (
    <Card
      ref={setNodeRef}
      {...attributes}
      {...listeners}
      style={{ transform: CSS.Translate.toString(transform) }}
      className={`cursor-grab touch-none py-0 ${isDragging ? 'opacity-50' : ''}`}
    >
      <CardContent className="space-y-2 p-3">
        <div className="flex items-start justify-between gap-2">
          <Link
            to={`/projects/${projectId}/issues/${issue.id}`}
            onClick={(e) => e.stopPropagation()}
            className="text-sm font-medium hover:underline"
          >
            {issue.title}
          </Link>
          <IssueTypeIcon type={issue.type} className="size-4 shrink-0 text-muted-foreground" />
        </div>
        <div className="flex items-center justify-between text-xs text-muted-foreground">
          <span>{issue.code}</span>
          <PriorityBadge priority={issue.priority} />
        </div>
        {issue.labels.length > 0 && (
          <div className="flex flex-wrap gap-1">
            {issue.labels.map((label) => (
              <LabelPill key={label.id} name={label.name} color={label.color} />
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  )
}

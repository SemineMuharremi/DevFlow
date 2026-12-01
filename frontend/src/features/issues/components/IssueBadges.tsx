import { Bug, CircleDot, Layers, SquareCheck } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { STATUS_CATEGORY_COLORS } from '@/lib/chartColors'
import type { IssuePriority, IssueStatus, IssueType } from '@/types/domain'

export function StatusBadge({ status }: { status: IssueStatus | null }) {
  if (!status) return null

  return (
    <Badge variant="outline" className="gap-1.5">
      <span className="size-2 rounded-full" style={{ background: STATUS_CATEGORY_COLORS[status.category] }} />
      {status.name}
    </Badge>
  )
}

const PRIORITY_VARIANT: Record<number, 'secondary' | 'warning' | 'destructive'> = {
  1: 'secondary',
  2: 'secondary',
  3: 'warning',
  4: 'destructive',
}

export function PriorityBadge({ priority }: { priority: IssuePriority | null }) {
  if (!priority) return null

  return <Badge variant={PRIORITY_VARIANT[priority.level] ?? 'secondary'}>{priority.name}</Badge>
}

const TYPE_ICON: Record<IssueType, typeof Bug> = {
  bug: Bug,
  task: SquareCheck,
  story: Layers,
  epic: CircleDot,
}

export function IssueTypeIcon({ type, className }: { type: IssueType; className?: string }) {
  const Icon = TYPE_ICON[type]
  return <Icon className={className ?? 'size-4'} />
}

export function LabelPill({ name, color }: { name: string; color: string }) {
  return (
    <span
      className="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
      style={{ backgroundColor: `${color}22`, color }}
    >
      {name}
    </span>
  )
}

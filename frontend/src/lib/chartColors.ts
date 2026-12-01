// Small categorical palette, distinct in both light and dark themes.
export const CHART_COLORS = ['#6366f1', '#06b6d4', '#f59e0b', '#ef4444', '#10b981', '#8b5cf6', '#ec4899', '#64748b']

export const STATUS_CATEGORY_COLORS: Record<string, string> = {
  backlog: '#64748b',
  todo: '#6366f1',
  in_progress: '#f59e0b',
  done: '#10b981',
  cancelled: '#ef4444',
}

export function colorForIndex(index: number): string {
  return CHART_COLORS[index % CHART_COLORS.length]
}

import { NavLink, useParams } from 'react-router-dom'
import { cn } from '@/lib/utils'

const TABS = [
  { to: '', label: 'Overview' },
  { to: 'board', label: 'Board' },
  { to: 'issues', label: 'Issues' },
  { to: 'sprints', label: 'Sprints' },
  { to: 'settings', label: 'Settings' },
]

export function ProjectTabs() {
  const { projectId } = useParams()

  return (
    <nav className="flex gap-4 border-b">
      {TABS.map((tab) => (
        <NavLink
          key={tab.label}
          to={`/projects/${projectId}${tab.to ? `/${tab.to}` : ''}`}
          end={tab.to === ''}
          className={({ isActive }) =>
            cn(
              'border-b-2 px-1 py-2 text-sm font-medium transition-colors',
              isActive ? 'border-primary text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground',
            )
          }
        >
          {tab.label}
        </NavLink>
      ))}
    </nav>
  )
}

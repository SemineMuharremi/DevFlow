import type { OrganizationRole } from './api'

export interface User {
  id: number
  name: string
  email: string
  avatar_url: string | null
}

export interface UserOrganizationMembership {
  id: number
  name: string
  slug: string
  role: OrganizationRole
}

export interface AuthenticatedUser extends User {
  email_verified_at: string | null
  organizations: UserOrganizationMembership[]
}

export interface Organization {
  id: number
  name: string
  slug: string
  owner_id: number
  my_role: OrganizationRole | null
  created_at: string
}

export interface OrganizationMember {
  id: number
  role: OrganizationRole
  user: User
  created_at: string
}

export interface OrganizationInvitation {
  id: number
  email: string
  role: Exclude<OrganizationRole, 'owner'>
  expires_at: string
  accepted_at: string | null
  invited_by: number | null
  created_at: string
}

export interface Project {
  id: number
  organization_id: number
  name: string
  key: string
  description: string | null
  is_restricted: boolean
  created_by: number | null
  created_at: string
  updated_at: string
}

// GET /projects/{project}/members returns raw user rows directly (no pivot wrapper).
export type ProjectMember = User

export type IssueType = 'task' | 'bug' | 'story' | 'epic'
export type StatusCategory = 'backlog' | 'todo' | 'in_progress' | 'done' | 'cancelled'
export type DependencyType = 'blocks' | 'relates_to'

export interface IssueStatus {
  id: number
  name: string
  category: StatusCategory
  position: number
}

export interface IssuePriority {
  id: number
  name: string
  level: number
}

export interface Label {
  id: number
  name: string
  color: string
}

export interface Issue {
  id: number
  project_id: number
  parent_issue_id: number | null
  number: number
  code: string
  title: string
  description: string | null
  type: IssueType
  status: IssueStatus | null
  priority: IssuePriority | null
  assignee_id: number | null
  reporter_id: number | null
  due_date: string | null
  estimate_points: number | null
  labels: Label[]
  created_at: string
  updated_at: string
}

export interface IssueDependency {
  id: number
  issue_id: number
  depends_on_issue_id: number
  type: DependencyType
  created_at: string
}

export interface ActivityLogEntry {
  id: number
  subject_type: string
  subject_id: number
  action: string
  actor_id: number | null
  changes: { before?: Record<string, unknown>; after?: Record<string, unknown> } | null
  created_at: string
}

export type SprintStatus = 'planned' | 'active' | 'completed'

export interface Sprint {
  id: number
  project_id: number
  name: string
  goal: string | null
  status: SprintStatus
  starts_on: string
  ends_on: string
  created_at: string
  updated_at: string
}

export interface SprintIssue {
  id: number
  issue_id: number
  added_at: string
  removed_at: string | null
}

export interface BurndownIssue {
  issue_id: number
  status_id?: number
  status_category: StatusCategory
  estimate_points: number | null
}

export interface BurndownResponse {
  sprint_id: number
  status: SprintStatus
  source: 'live' | 'snapshot'
  issues: BurndownIssue[]
}

export interface VelocityPoint {
  sprint_id: number
  sprint_name: string
  completed_points: number
  total_points: number
}

export interface Comment {
  id: number
  commentable_type: string
  commentable_id: number
  parent_comment_id: number | null
  author_id: number | null
  body: string
  created_at: string
  updated_at: string
}

export interface AppNotification {
  id: number
  type: string
  data: Record<string, unknown>
  read_at: string | null
  created_at: string
}

export interface AiRequestLog {
  id: number
  feature: string
  provider: string
  status: 'pending' | 'succeeded' | 'failed' | 'invalid_response'
  output: Record<string, unknown> | null
  error: string | null
  latency_ms: number | null
  created_at: string
}

export interface ProjectAnalyticsOverview {
  project_id: number
  status_breakdown: Array<{ status_id: number; name: string; category: StatusCategory; count: number }>
  workload: Array<{ assignee_id: number; issue_count: number; total_points: number | null }>
  overdue_count: number
}

export interface OrganizationAnalyticsOverview {
  organization_id: number
  projects: Array<{ id: number; name: string; key: string; member_count: number; issue_count: number }>
  status_breakdown: Array<{ category: StatusCategory; count: number }>
}

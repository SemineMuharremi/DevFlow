export interface PaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
  links?: { next: string | null; prev: string | null }
}

export interface ResourceResponse<T> {
  data: T
}

export type OrganizationRole = 'owner' | 'admin' | 'project_manager' | 'developer' | 'viewer'

export const ORGANIZATION_ROLE_RANK: Record<OrganizationRole, number> = {
  owner: 4,
  admin: 3,
  project_manager: 2,
  developer: 1,
  viewer: 0,
}

export function roleAtLeast(role: OrganizationRole | null | undefined, min: OrganizationRole): boolean {
  if (!role) return false
  return ORGANIZATION_ROLE_RANK[role] >= ORGANIZATION_ROLE_RANK[min]
}

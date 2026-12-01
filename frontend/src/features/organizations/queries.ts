export const organizationKeys = {
  all: ['organizations'] as const,
  list: () => [...organizationKeys.all, 'list'] as const,
  detail: (id: number) => [...organizationKeys.all, 'detail', id] as const,
  members: (id: number) => [...organizationKeys.all, id, 'members'] as const,
  invitations: (id: number) => [...organizationKeys.all, id, 'invitations'] as const,
  settings: (id: number) => [...organizationKeys.all, id, 'settings'] as const,
  analytics: (id: number) => [...organizationKeys.all, id, 'analytics'] as const,
  activity: (id: number) => [...organizationKeys.all, id, 'activity'] as const,
}

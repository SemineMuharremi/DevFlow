export const projectKeys = {
  all: ['projects'] as const,
  list: () => [...projectKeys.all, 'list'] as const,
  detail: (id: number) => [...projectKeys.all, 'detail', id] as const,
  members: (id: number) => [...projectKeys.all, id, 'members'] as const,
  analyticsOverview: (id: number) => [...projectKeys.all, id, 'analytics', 'overview'] as const,
  analyticsVelocity: (id: number) => [...projectKeys.all, id, 'analytics', 'velocity'] as const,
}

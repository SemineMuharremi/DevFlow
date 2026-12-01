export const sprintKeys = {
  list: (projectId: number) => ['projects', projectId, 'sprints'] as const,
  detail: (projectId: number, sprintId: number) => ['projects', projectId, 'sprints', sprintId] as const,
  burndown: (projectId: number, sprintId: number) => ['projects', projectId, 'sprints', sprintId, 'burndown'] as const,
}

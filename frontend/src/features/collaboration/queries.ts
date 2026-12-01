export const collaborationKeys = {
  notifications: ['notifications'] as const,
  comments: (issueId: number) => ['issues', issueId, 'comments'] as const,
}

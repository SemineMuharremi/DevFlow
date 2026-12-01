import { z } from 'zod'

export const issueTypeEnum = z.enum(['task', 'bug', 'story', 'epic'])

export const createIssueSchema = z.object({
  title: z.string().min(1, 'Title is required').max(255),
  description: z.string().max(10000).optional(),
  type: issueTypeEnum,
  status_id: z.number(),
  priority_id: z.number().optional(),
  assignee_id: z.number().optional(),
  due_date: z.string().optional(),
  estimate_points: z.number().min(0).optional(),
  label_ids: z.array(z.number()).optional(),
})
export type CreateIssueFormValues = z.infer<typeof createIssueSchema>

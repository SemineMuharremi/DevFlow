import { z } from 'zod'

export const createProjectSchema = z.object({
  name: z.string().min(1, 'Name is required').max(255),
  key: z
    .string()
    .min(1, 'Key is required')
    .max(10, 'Key must be 10 characters or fewer')
    .regex(/^[A-Za-z0-9_-]+$/, 'Letters, numbers, dashes and underscores only'),
  description: z.string().max(2000).optional(),
  is_restricted: z.boolean().optional(),
})
export type CreateProjectFormValues = z.infer<typeof createProjectSchema>

export const updateProjectSchema = z.object({
  name: z.string().min(1, 'Name is required').max(255),
  description: z.string().max(2000).optional(),
  is_restricted: z.boolean().optional(),
})
export type UpdateProjectFormValues = z.infer<typeof updateProjectSchema>

import { z } from 'zod'

export const createSprintSchema = z
  .object({
    name: z.string().min(1, 'Name is required').max(255),
    goal: z.string().max(2000).optional(),
    starts_on: z.string().min(1, 'Start date is required'),
    ends_on: z.string().min(1, 'End date is required'),
  })
  .refine((data) => data.ends_on >= data.starts_on, { message: 'End date must be on or after the start date', path: ['ends_on'] })
export type CreateSprintFormValues = z.infer<typeof createSprintSchema>

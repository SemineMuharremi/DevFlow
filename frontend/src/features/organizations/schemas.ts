import { z } from 'zod'

export const createOrganizationSchema = z.object({
  name: z.string().min(1, 'Organization name is required').max(255),
})
export type CreateOrganizationFormValues = z.infer<typeof createOrganizationSchema>

export const inviteMemberSchema = z.object({
  email: z.string().min(1, 'Email is required').email('Enter a valid email address'),
  role: z.enum(['admin', 'project_manager', 'developer', 'viewer']),
})
export type InviteMemberFormValues = z.infer<typeof inviteMemberSchema>

import type { AuthenticatedUser } from '@/types/domain'

export const mockUser: AuthenticatedUser = {
  id: 1,
  name: 'Jane Doe',
  email: 'jane@example.com',
  avatar_url: null,
  email_verified_at: '2026-01-01T00:00:00Z',
  organizations: [{ id: 1, name: 'Acme Inc', slug: 'acme-inc', role: 'owner' }],
}

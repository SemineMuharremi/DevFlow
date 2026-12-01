import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { mockUser } from '@/test/fixtures'
import { OrganizationMembersPage } from './OrganizationMembersPage'

const org = { id: 1, name: 'Acme Inc', slug: 'acme-inc', owner_id: mockUser.id, created_at: '2026-01-01' }

function mockMembersEndpoints(api: ReturnType<typeof mockApiClient>, role: 'admin' | 'developer') {
  api.get.mockImplementation((url: string) => {
    if (url === '/organizations') return Promise.resolve({ data: { data: [{ ...org, my_role: role }] } })
    if (url === '/organizations/1/members') {
      return Promise.resolve({
        data: {
          data: [
            { id: 1, role: 'owner', user: { id: 1, name: 'Owner User', email: 'owner@example.com', avatar_url: null }, created_at: '2026-01-01' },
            { id: 2, role, user: mockUser, created_at: '2026-01-01' },
          ],
        },
      })
    }
    if (url === '/organizations/1/invitations') return Promise.resolve({ data: { data: [] } })
    return Promise.reject(new Error(`unexpected GET ${url}`))
  })
}

describe('OrganizationMembersPage — role-based UI restrictions', () => {
  it('hides the invite form and role editors from a non-admin member', async () => {
    const api = mockApiClient()
    mockMembersEndpoints(api, 'developer')

    renderWithProviders(<OrganizationMembersPage />, { withOrganization: true })

    await screen.findByText('Owner User')

    expect(screen.queryByText(/invite a teammate/i)).not.toBeInTheDocument()
    expect(screen.queryByRole('combobox')).not.toBeInTheDocument()
  })

  it('shows the invite form and role editors to an admin, and submits an invite', async () => {
    const api = mockApiClient()
    mockMembersEndpoints(api, 'admin')
    api.post.mockResolvedValue({ data: { data: { id: 10, email: 'new@example.com', role: 'developer' } } })

    renderWithProviders(<OrganizationMembersPage />, { withOrganization: true })

    await screen.findByText(/invite a teammate/i)

    await userEvent.type(screen.getByPlaceholderText(/teammate@example.com/i), 'new@example.com')
    await userEvent.click(screen.getByRole('button', { name: /^invite$/i }))

    await waitFor(() =>
      expect(api.post).toHaveBeenCalledWith('/organizations/1/invitations', { email: 'new@example.com', role: 'developer' }),
    )
  })
})

import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { getActiveOrganizationId } from '@/api/client'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { mockUser } from '@/test/fixtures'
import { useActiveOrganization } from '../useActiveOrganization'
import { OrganizationSwitcher } from './OrganizationSwitcher'

const orgs = [
  { id: 1, name: 'Acme Inc', slug: 'acme-inc', owner_id: mockUser.id, my_role: 'owner' as const, created_at: '2026-01-01' },
  { id: 2, name: 'Globex Corp', slug: 'globex-corp', owner_id: 99, my_role: 'developer' as const, created_at: '2026-01-02' },
]

function mockOrganizationsList() {
  const api = mockApiClient()
  api.get.mockImplementation((url: string) => {
    if (url === '/organizations') return Promise.resolve({ data: { data: orgs } })
    return Promise.reject(new Error(`unexpected GET ${url}`))
  })
  return api
}

/** Exercises the real switchOrganization logic without going through Radix's portal UI. */
function SwitcherHarness() {
  const { activeOrganization, switchOrganization } = useActiveOrganization()

  return (
    <div>
      <p data-testid="active-name">{activeOrganization?.name}</p>
      <button onClick={() => switchOrganization(2)}>Switch to Globex</button>
    </div>
  )
}

describe('OrganizationSwitcher', () => {
  it('lists organizations and shows the active one', async () => {
    mockOrganizationsList()

    renderWithProviders(<OrganizationSwitcher />, { withOrganization: true })

    expect(await screen.findByRole('button', { name: /acme inc/i })).toBeInTheDocument()
  })

  it('defaults to the first organization when none is stored yet', async () => {
    mockOrganizationsList()

    renderWithProviders(<SwitcherHarness />, { withOrganization: true })

    await waitFor(() => expect(screen.getByTestId('active-name')).toHaveTextContent('Acme Inc'))
    expect(getActiveOrganizationId()).toBe(1)
  })

  it('switching organizations updates both the UI and the active-organization id used for API requests', async () => {
    mockOrganizationsList()

    renderWithProviders(<SwitcherHarness />, { withOrganization: true })

    await waitFor(() => expect(screen.getByTestId('active-name')).toHaveTextContent('Acme Inc'))

    await userEvent.click(screen.getByRole('button', { name: /switch to globex/i }))

    await waitFor(() => expect(screen.getByTestId('active-name')).toHaveTextContent('Globex Corp'))
    expect(getActiveOrganizationId()).toBe(2)
  })
})

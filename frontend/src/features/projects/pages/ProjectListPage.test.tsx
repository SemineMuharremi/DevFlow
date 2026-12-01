import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { ProjectListPage } from './ProjectListPage'

describe('ProjectListPage', () => {
  it('renders an empty state when there are no projects', async () => {
    const api = mockApiClient()
    api.get.mockResolvedValue({ data: { data: [] } })

    renderWithProviders(<ProjectListPage />)

    expect(await screen.findByText(/no projects yet/i)).toBeInTheDocument()
  })

  it('lists existing projects', async () => {
    const api = mockApiClient()
    api.get.mockResolvedValue({
      data: {
        data: [
          { id: 1, organization_id: 1, name: 'Website Revamp', key: 'WEB', description: null, is_restricted: false, created_by: 1, created_at: '', updated_at: '' },
        ],
      },
    })

    renderWithProviders(<ProjectListPage />)

    expect(await screen.findByText('Website Revamp')).toBeInTheDocument()
    expect(screen.getByText('WEB')).toBeInTheDocument()
  })

  it('creates a project and submits the correct payload', async () => {
    const api = mockApiClient()
    api.get.mockResolvedValue({ data: { data: [] } })
    api.post.mockResolvedValue({
      data: { data: { id: 1, organization_id: 1, name: 'New Project', key: 'NEW', description: null, is_restricted: false, created_by: 1, created_at: '', updated_at: '' } },
    })

    renderWithProviders(<ProjectListPage />)

    await screen.findByText(/no projects yet/i)
    await userEvent.click(screen.getByRole('button', { name: /new project/i }))

    await userEvent.type(screen.getByPlaceholderText(/website revamp/i), 'New Project')
    await userEvent.type(screen.getByPlaceholderText('WEB'), 'new')

    await userEvent.click(screen.getByRole('button', { name: /create project/i }))

    await waitFor(() =>
      expect(api.post).toHaveBeenCalledWith('/projects', expect.objectContaining({ name: 'New Project', key: 'NEW' })),
    )
  })
})

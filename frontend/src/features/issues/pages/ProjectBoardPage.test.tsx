import { screen, waitFor } from '@testing-library/react'
import { Route, Routes } from 'react-router-dom'
import { describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { ProjectBoardPage } from './ProjectBoardPage'

const statuses = [
  { id: 1, name: 'To Do', category: 'todo', position: 0 },
  { id: 2, name: 'Done', category: 'done', position: 1 },
]

const issues = [
  { id: 1, project_id: 1, parent_issue_id: null, number: 1, code: 'WEB-1', title: 'Fix login bug', description: null, type: 'bug', status: statuses[0], priority: null, assignee_id: null, reporter_id: 1, due_date: null, estimate_points: null, labels: [], created_at: '', updated_at: '' },
  { id: 2, project_id: 1, parent_issue_id: null, number: 2, code: 'WEB-2', title: 'Ship the landing page', description: null, type: 'task', status: statuses[1], priority: null, assignee_id: null, reporter_id: 1, due_date: null, estimate_points: null, labels: [], created_at: '', updated_at: '' },
]

function mockBoardEndpoints() {
  const api = mockApiClient()
  api.get.mockImplementation((url: string) => {
    if (url === '/organizations') return Promise.resolve({ data: { data: [{ id: 1, name: 'Acme', slug: 'acme', owner_id: 1, my_role: 'owner', created_at: '' }] } })
    if (url === '/organizations/1/statuses') return Promise.resolve({ data: { data: statuses } })
    if (url === '/projects/1') return Promise.resolve({ data: { data: { id: 1, organization_id: 1, name: 'Website Revamp', key: 'WEB', description: null, is_restricted: false, created_by: 1, created_at: '', updated_at: '' } } })
    if (url.startsWith('/projects/1/issues')) return Promise.resolve({ data: { data: issues } })
    return Promise.reject(new Error(`unexpected GET ${url}`))
  })
  return api
}

describe('ProjectBoardPage', () => {
  it('groups issues into the correct status columns', async () => {
    mockBoardEndpoints()

    renderWithProviders(
      <Routes>
        <Route path="/projects/:projectId/board" element={<ProjectBoardPage />} />
      </Routes>,
      { route: '/projects/1/board', withOrganization: true },
    )

    await screen.findByText('Fix login bug')

    const todoColumn = screen.getByText('To Do').closest('div')!.parentElement!
    const doneColumn = screen.getByText('Done').closest('div')!.parentElement!

    await waitFor(() => {
      expect(todoColumn).toHaveTextContent('Fix login bug')
      expect(doneColumn).toHaveTextContent('Ship the landing page')
      expect(todoColumn).not.toHaveTextContent('Ship the landing page')
    })
  })
})

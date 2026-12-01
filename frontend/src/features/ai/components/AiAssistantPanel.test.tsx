import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import type { Issue, IssuePriority } from '@/types/domain'
import { AiAssistantPanel } from './AiAssistantPanel'

const issue: Issue = {
  id: 1,
  project_id: 1,
  parent_issue_id: null,
  number: 1,
  code: 'WEB-1',
  title: 'Fix login bug',
  description: null,
  type: 'bug',
  status: { id: 1, name: 'To Do', category: 'todo', position: 0 },
  priority: null,
  assignee_id: null,
  reporter_id: 1,
  due_date: null,
  estimate_points: null,
  labels: [],
  created_at: '',
  updated_at: '',
}

const priorities: IssuePriority[] = [
  { id: 1, name: 'Low', level: 1 },
  { id: 2, name: 'High', level: 3 },
]

describe('AiAssistantPanel', () => {
  it('shows a suggestion as a suggestion (not applied) until the user accepts it', async () => {
    const api = mockApiClient()
    api.post.mockResolvedValue({ data: { data: { description: 'A clear, AI-written description.' } } })

    renderWithProviders(<AiAssistantPanel projectId={1} issue={issue} priorities={priorities} />)

    await userEvent.click(screen.getByRole('button', { name: /generate description/i }))

    expect(await screen.findByText(/a clear, ai-written description/i)).toBeInTheDocument()
    expect(screen.getByText(/ai suggestion — not saved yet/i)).toBeInTheDocument()

    // Not applied yet — no PATCH has been sent.
    expect(api.patch).not.toHaveBeenCalled()

    await userEvent.click(screen.getByRole('button', { name: /use this description/i }))

    await waitFor(() =>
      expect(api.patch).toHaveBeenCalledWith(
        '/projects/1/issues/1',
        expect.objectContaining({ description: 'A clear, AI-written description.' }),
      ),
    )
  })

  it('discarding a suggestion never applies it', async () => {
    const api = mockApiClient()
    api.post.mockResolvedValue({ data: { data: { description: 'Some suggestion.' } } })

    renderWithProviders(<AiAssistantPanel projectId={1} issue={issue} priorities={priorities} />)

    await userEvent.click(screen.getByRole('button', { name: /generate description/i }))
    await screen.findByText(/some suggestion/i)

    await userEvent.click(screen.getByRole('button', { name: /discard/i }))

    expect(screen.queryByText(/some suggestion/i)).not.toBeInTheDocument()
    expect(api.patch).not.toHaveBeenCalled()
  })

  it('shows a graceful message when the AI provider is unavailable', async () => {
    const api = mockApiClient()
    api.post.mockRejectedValue(
      Object.assign(new Error('unavailable'), { isAxiosError: true, response: { status: 503, data: { code: 'ai_unavailable' } } }),
    )

    renderWithProviders(<AiAssistantPanel projectId={1} issue={issue} priorities={priorities} />)

    await userEvent.click(screen.getByRole('button', { name: /suggest priority/i }))

    expect(await screen.findByText(/temporarily unavailable/i)).toBeInTheDocument()
  })
})

import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { mockUser } from '@/test/fixtures'
import { RegisterPage } from './RegisterPage'

describe('RegisterPage', () => {
  let api: ReturnType<typeof mockApiClient>

  beforeEach(() => {
    api = mockApiClient()
    api.get.mockRejectedValue(Object.assign(new Error('Unauthenticated.'), { isAxiosError: true, response: { status: 401 } }))
  })

  it('rejects mismatched password confirmation client-side', async () => {
    renderWithProviders(<RegisterPage />, { route: '/register' })

    await userEvent.type(screen.getByLabelText(/^name$/i), 'Jane Doe')
    await userEvent.type(screen.getByLabelText(/^email$/i), 'jane@example.com')
    await userEvent.type(screen.getByLabelText(/^password$/i), 'password123')
    await userEvent.type(screen.getByLabelText(/confirm password/i), 'different123')
    await userEvent.click(screen.getByRole('button', { name: /create account/i }))

    expect(await screen.findByText(/passwords do not match/i)).toBeInTheDocument()
    expect(api.post).not.toHaveBeenCalled()
  })

  it('registers successfully with matching passwords', async () => {
    api.post.mockResolvedValue({ data: { data: mockUser } })

    renderWithProviders(<RegisterPage />, { route: '/register' })

    await userEvent.type(screen.getByLabelText(/^name$/i), 'Jane Doe')
    await userEvent.type(screen.getByLabelText(/^email$/i), 'jane@example.com')
    await userEvent.type(screen.getByLabelText(/^password$/i), 'password123')
    await userEvent.type(screen.getByLabelText(/confirm password/i), 'password123')
    await userEvent.click(screen.getByRole('button', { name: /create account/i }))

    await waitFor(() => expect(api.post).toHaveBeenCalledWith('/register', expect.objectContaining({ email: 'jane@example.com' })))
    expect(screen.queryByText(/unable to create your account/i)).not.toBeInTheDocument()
  })
})

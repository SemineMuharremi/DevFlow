import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { mockUser } from '@/test/fixtures'
import { LoginPage } from './LoginPage'

describe('LoginPage', () => {
  let api: ReturnType<typeof mockApiClient>

  beforeEach(() => {
    api = mockApiClient()
    api.get.mockRejectedValue(Object.assign(new Error('Unauthenticated.'), { isAxiosError: true, response: { status: 401 } }))
  })

  it('shows validation errors when submitted empty', async () => {
    renderWithProviders(<LoginPage />, { route: '/login' })

    await userEvent.click(await screen.findByRole('button', { name: /sign in/i }))

    expect(await screen.findByText(/email is required/i)).toBeInTheDocument()
    expect(await screen.findByText(/password is required/i)).toBeInTheDocument()
    expect(api.post).not.toHaveBeenCalled()
  })

  it('shows a server error message on invalid credentials', async () => {
    api.post.mockRejectedValue(
      Object.assign(new Error('Validation failed'), {
        isAxiosError: true,
        response: {
          status: 422,
          data: { message: 'The given data was invalid.', errors: { email: ['bad'] }, code: 'validation_error' },
        },
      }),
    )

    renderWithProviders(<LoginPage />, { route: '/login' })

    await userEvent.type(screen.getByLabelText(/email/i), 'jane@example.com')
    await userEvent.type(screen.getByLabelText(/password/i), 'wrong-password')
    await userEvent.click(screen.getByRole('button', { name: /sign in/i }))

    expect(await screen.findByText(/the given data was invalid/i)).toBeInTheDocument()
  })

  it('logs in successfully with valid credentials', async () => {
    api.post.mockResolvedValue({ data: { data: mockUser } })

    renderWithProviders(<LoginPage />, { route: '/login' })

    await userEvent.type(screen.getByLabelText(/email/i), mockUser.email)
    await userEvent.type(screen.getByLabelText(/password/i), 'correct-password')
    await userEvent.click(screen.getByRole('button', { name: /sign in/i }))

    await waitFor(() =>
      expect(api.post).toHaveBeenCalledWith(
        '/login',
        expect.objectContaining({ email: mockUser.email, password: 'correct-password' }),
      ),
    )
    expect(screen.queryByText(/unable to sign in/i)).not.toBeInTheDocument()
  })
})

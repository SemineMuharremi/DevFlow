import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { ForgotPasswordPage } from './ForgotPasswordPage'

describe('ForgotPasswordPage', () => {
  let api: ReturnType<typeof mockApiClient>

  beforeEach(() => {
    api = mockApiClient()
    api.get.mockRejectedValue(Object.assign(new Error('Unauthenticated.'), { isAxiosError: true, response: { status: 401 } }))
  })

  it('shows a confirmation message after submitting a valid email', async () => {
    api.post.mockResolvedValue({ data: { message: 'ok' } })

    renderWithProviders(<ForgotPasswordPage />, { route: '/forgot-password' })

    await userEvent.type(screen.getByLabelText(/email/i), 'jane@example.com')
    await userEvent.click(screen.getByRole('button', { name: /send reset link/i }))

    expect(await screen.findByText(/reset link is on its way/i)).toBeInTheDocument()
    expect(api.post).toHaveBeenCalledWith('/password/forgot', { email: 'jane@example.com' })
  })

  it('validates the email field', async () => {
    renderWithProviders(<ForgotPasswordPage />, { route: '/forgot-password' })

    await userEvent.click(screen.getByRole('button', { name: /send reset link/i }))

    expect(await screen.findByText(/email is required/i)).toBeInTheDocument()
    expect(api.post).not.toHaveBeenCalled()
  })
})

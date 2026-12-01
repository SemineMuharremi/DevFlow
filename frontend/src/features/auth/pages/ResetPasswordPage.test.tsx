import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it } from 'vitest'
import { mockApiClient, renderWithProviders } from '@/test/test-utils'
import { ResetPasswordPage } from './ResetPasswordPage'

describe('ResetPasswordPage', () => {
  let api: ReturnType<typeof mockApiClient>

  beforeEach(() => {
    api = mockApiClient()
    api.get.mockRejectedValue(Object.assign(new Error('Unauthenticated.'), { isAxiosError: true, response: { status: 401 } }))
  })

  it('shows an error state when the link is missing required parameters', () => {
    renderWithProviders(<ResetPasswordPage />, { route: '/reset-password' })

    expect(screen.getByText(/invalid or missing required parameters/i)).toBeInTheDocument()
  })

  it('submits the new password with the token and email from the URL', async () => {
    api.post.mockResolvedValue({ data: { message: 'ok' } })

    renderWithProviders(<ResetPasswordPage />, { route: '/reset-password?token=abc123&email=jane%40example.com' })

    await userEvent.type(screen.getByLabelText(/^new password$/i), 'newpassword123')
    await userEvent.type(screen.getByLabelText(/confirm new password/i), 'newpassword123')
    await userEvent.click(screen.getByRole('button', { name: /reset password/i }))

    expect(api.post).toHaveBeenCalledWith('/password/reset', {
      token: 'abc123',
      email: 'jane@example.com',
      password: 'newpassword123',
      password_confirmation: 'newpassword123',
    })
  })

  it('rejects mismatched passwords', async () => {
    renderWithProviders(<ResetPasswordPage />, { route: '/reset-password?token=abc123&email=jane%40example.com' })

    await userEvent.type(screen.getByLabelText(/^new password$/i), 'newpassword123')
    await userEvent.type(screen.getByLabelText(/confirm new password/i), 'different123')
    await userEvent.click(screen.getByRole('button', { name: /reset password/i }))

    expect(await screen.findByText(/passwords do not match/i)).toBeInTheDocument()
    expect(api.post).not.toHaveBeenCalled()
  })
})

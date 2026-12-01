import { QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { beforeEach, describe, expect, it } from 'vitest'
import { ThemeProvider } from '@/components/theme/ThemeProvider'
import { AuthProvider } from '@/features/auth/AuthProvider'
import { mockUser } from '@/test/fixtures'
import { createTestQueryClient, mockApiClient } from '@/test/test-utils'
import { GuestRoute } from './GuestRoute'
import { ProtectedRoute } from './ProtectedRoute'

function renderApp(initialRoute: string) {
  const queryClient = createTestQueryClient()

  return render(
    <QueryClientProvider client={queryClient}>
      <ThemeProvider>
        <AuthProvider>
          <MemoryRouter initialEntries={[initialRoute]}>
            <Routes>
              <Route element={<GuestRoute />}>
                <Route path="/login" element={<div>Login Page</div>} />
              </Route>
              <Route element={<ProtectedRoute />}>
                <Route path="/" element={<div>Dashboard Page</div>} />
              </Route>
            </Routes>
          </MemoryRouter>
        </AuthProvider>
      </ThemeProvider>
    </QueryClientProvider>,
  )
}

describe('route protection', () => {
  let api: ReturnType<typeof mockApiClient>

  beforeEach(() => {
    api = mockApiClient()
  })

  it('redirects an unauthenticated user from a protected route to /login', async () => {
    api.get.mockRejectedValue(Object.assign(new Error('Unauthenticated.'), { isAxiosError: true, response: { status: 401 } }))

    renderApp('/')

    expect(await screen.findByText('Login Page')).toBeInTheDocument()
  })

  it('renders the protected route once authenticated', async () => {
    api.get.mockResolvedValue({ data: { data: mockUser } })

    renderApp('/')

    expect(await screen.findByText('Dashboard Page')).toBeInTheDocument()
  })

  it('redirects an already-authenticated user away from /login', async () => {
    api.get.mockResolvedValue({ data: { data: mockUser } })

    renderApp('/login')

    expect(await screen.findByText('Dashboard Page')).toBeInTheDocument()
  })
})

import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import axios from 'axios'
import type { ReactElement, ReactNode } from 'react'
import { MemoryRouter } from 'react-router-dom'
import { vi } from 'vitest'
import { apiClient } from '@/api/client'
import { ThemeProvider } from '@/components/theme/ThemeProvider'
import { AuthProvider } from '@/features/auth/AuthProvider'
import { OrganizationProvider } from '@/features/organizations/OrganizationContext'

/**
 * Spies on the shared apiClient's HTTP methods rather than module-mocking
 * (`vi.mock`) — more robust here, and lets tests configure exactly the
 * response/rejection a given call should produce without caring about the
 * transport layer at all. Also stubs the bare axios.get call the CSRF
 * cookie bootstrap uses, so it never attempts a real network request.
 */
export function mockApiClient() {
  vi.spyOn(axios, 'get').mockResolvedValue({ data: null })

  return {
    get: vi.spyOn(apiClient, 'get'),
    post: vi.spyOn(apiClient, 'post'),
    patch: vi.spyOn(apiClient, 'patch'),
    delete: vi.spyOn(apiClient, 'delete'),
  }
}

export function createTestQueryClient() {
  return new QueryClient({
    defaultOptions: {
      queries: { retry: false },
      mutations: { retry: false },
    },
  })
}

export function renderWithProviders(
  ui: ReactElement,
  {
    route = '/',
    queryClient = createTestQueryClient(),
    withOrganization = false,
  }: { route?: string; queryClient?: QueryClient; withOrganization?: boolean } = {},
) {
  function Wrapper({ children }: { children: ReactNode }) {
    const inner = withOrganization ? <OrganizationProvider>{children}</OrganizationProvider> : children

    return (
      <QueryClientProvider client={queryClient}>
        <ThemeProvider>
          <AuthProvider>
            <MemoryRouter initialEntries={[route]}>{inner}</MemoryRouter>
          </AuthProvider>
        </ThemeProvider>
      </QueryClientProvider>
    )
  }

  return render(ui, { wrapper: Wrapper })
}

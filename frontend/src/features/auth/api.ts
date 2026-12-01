import { apiClient } from '@/api/client'
import type { ResourceResponse } from '@/types/api'
import type { AuthenticatedUser } from '@/types/domain'

export interface RegisterPayload {
  name: string
  email: string
  password: string
  password_confirmation: string
}

export interface LoginPayload {
  email: string
  password: string
  remember?: boolean
}

export async function registerUser(payload: RegisterPayload): Promise<AuthenticatedUser> {
  const { data } = await apiClient.post<ResourceResponse<AuthenticatedUser>>('/register', payload)
  return data.data
}

export async function login(payload: LoginPayload): Promise<AuthenticatedUser> {
  const { data } = await apiClient.post<ResourceResponse<AuthenticatedUser>>('/login', payload)
  return data.data
}

export async function logout(): Promise<void> {
  await apiClient.post('/logout')
}

export async function fetchCurrentUser(): Promise<AuthenticatedUser> {
  const { data } = await apiClient.get<ResourceResponse<AuthenticatedUser>>('/me')
  return data.data
}

export async function forgotPassword(email: string): Promise<void> {
  await apiClient.post('/password/forgot', { email })
}

export async function resetPassword(payload: {
  token: string
  email: string
  password: string
  password_confirmation: string
}): Promise<void> {
  await apiClient.post('/password/reset', payload)
}

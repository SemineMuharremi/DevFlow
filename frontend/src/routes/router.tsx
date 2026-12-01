import { createBrowserRouter } from 'react-router-dom'
import { ForgotPasswordPage } from '@/features/auth/pages/ForgotPasswordPage'
import { LoginPage } from '@/features/auth/pages/LoginPage'
import { RegisterPage } from '@/features/auth/pages/RegisterPage'
import { ResetPasswordPage } from '@/features/auth/pages/ResetPasswordPage'
import { CreateOrganizationPage } from '@/features/organizations/pages/CreateOrganizationPage'
import { OrganizationMembersPage } from '@/features/organizations/pages/OrganizationMembersPage'
import { ProjectDetailPage } from '@/features/projects/pages/ProjectDetailPage'
import { ProjectListPage } from '@/features/projects/pages/ProjectListPage'
import { ProjectBoardPage } from '@/features/issues/pages/ProjectBoardPage'
import { ProjectIssueListPage } from '@/features/issues/pages/ProjectIssueListPage'
import { IssueDetailPage } from '@/features/issues/pages/IssueDetailPage'
import { ProjectSprintsPage } from '@/features/sprints/pages/ProjectSprintsPage'
import { SprintDetailPage } from '@/features/sprints/pages/SprintDetailPage'
import { ProjectSettingsPage } from '@/features/projects/pages/ProjectSettingsPage'
import { SettingsPage } from '@/features/settings/pages/SettingsPage'
import { AppLayout } from '@/layouts/AppLayout'
import { DashboardPage } from '@/pages/DashboardPage'
import { GuestRoute } from './GuestRoute'
import { OrganizationProviderOutlet } from './OrganizationProviderOutlet'
import { ProtectedRoute } from './ProtectedRoute'
import { RequireOrganization } from './RequireOrganization'

export const router = createBrowserRouter([
  {
    element: <GuestRoute />,
    children: [
      { path: '/login', element: <LoginPage /> },
      { path: '/register', element: <RegisterPage /> },
      { path: '/forgot-password', element: <ForgotPasswordPage /> },
      { path: '/reset-password', element: <ResetPasswordPage /> },
    ],
  },
  {
    element: <ProtectedRoute />,
    children: [
      {
        element: <OrganizationProviderOutlet />,
        children: [
          { path: '/organizations/new', element: <CreateOrganizationPage /> },
          {
            element: <RequireOrganization />,
            children: [
              {
                element: <AppLayout />,
                children: [
                  { path: '/', element: <DashboardPage /> },
                  { path: '/projects', element: <ProjectListPage /> },
                  { path: '/projects/:projectId', element: <ProjectDetailPage /> },
                  { path: '/projects/:projectId/board', element: <ProjectBoardPage /> },
                  { path: '/projects/:projectId/issues', element: <ProjectIssueListPage /> },
                  { path: '/projects/:projectId/issues/:issueId', element: <IssueDetailPage /> },
                  { path: '/projects/:projectId/sprints', element: <ProjectSprintsPage /> },
                  { path: '/projects/:projectId/sprints/:sprintId', element: <SprintDetailPage /> },
                  { path: '/projects/:projectId/settings', element: <ProjectSettingsPage /> },
                  { path: '/members', element: <OrganizationMembersPage /> },
                  { path: '/settings', element: <SettingsPage /> },
                ],
              },
            ],
          },
        ],
      },
    ],
  },
])

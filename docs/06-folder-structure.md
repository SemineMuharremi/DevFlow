# 06 — Folder Structure

## Backend (Laravel)

Modules live as domain folders under `app/Modules`, not the default flat `app/Http`, `app/Models` — this is what makes the "modular" in modular monolith real rather than aspirational.

```
backend/
  app/
    Modules/
      Auth/
        Models/              # User (shared) lives here as the module "owner"
        Http/Controllers/
        Http/Requests/
        Http/Resources/
      Organizations/
        Models/               Organization, OrganizationMember, OrganizationInvitation
        Actions/               CreateOrganizationAction, InviteMemberAction, AcceptInvitationAction
        Services/              OrganizationMembershipService
        Policies/
        Http/{Controllers,Requests,Resources}/
        Events/                 OrganizationCreated, MemberInvited, MemberJoined
      Projects/
        Models/ Actions/ Services/ Policies/ Http/ Events/
      Issues/
        Models/                Issue, Label, IssueDependency
        Actions/                CreateIssueAction, MoveIssueAction, ChangeIssueStatusAction
        Services/
        Policies/
        Http/
        Events/                 IssueCreated, IssueStatusChanged, IssueAssigned
      ReferenceData/            IssueStatus, IssuePriority (statuses/priorities module)
      Sprints/
        Models/                Sprint, SprintIssue, SprintSnapshot
        Actions/                StartSprintAction, CloseSprintAction
      Collaboration/            Comments, Mentions
      Notifications/            listeners for cross-module events, NotificationService
      ActivityLog/              listener-only module, ActivityLogger service
      Analytics/                read-only query services, no Actions
      Ai/
        Contracts/              AiProvider interface
        Providers/              OpenAiProvider, NullAiProvider (used when AI is disabled)
        Services/               AiAssistantService (validation, fallback)
        Jobs/                   (planned) async AI jobs — v1 runs AI requests synchronously
        Http/
      Settings/
    Support/                    shared traits (BelongsToOrganization), shared value objects
    Providers/                  Laravel service providers (bind AiProvider impl, module event mapping)
  bootstrap/
  config/
  database/
    migrations/                 one file per table, module-prefixed timestamps are fine; migrations reference module via comment, not folder (Laravel constraint)
    factories/                  one factory per model, mirrors Modules/ namespace
    seeders/                    DemoDataSeeder (realistic seed for local/dev, never run in prod)
  routes/
    api.php                     includes per-module route files
    api/
      auth.php
      organizations.php
      projects.php
      issues.php
      sprints.php
      ai.php
  tests/
    Feature/<Module>/           mirrors app/Modules structure
    Unit/<Module>/
  docker/
    php/Dockerfile
    nginx/default.conf
  .env.example
  Dockerfile
```

Rationale for `app/Modules` over Laravel's default `app/Http`, `app/Models` flat layout: the flat layout actively encourages the cross-module reach-in this architecture forbids (nothing stops `IssueController` from importing `OrganizationMember` directly). Namespacing by module and only exposing `Actions`/`Services`/`Events` as the public surface makes violations visible in code review (an `Issues` class importing `Organizations\Models\*` directly is an instant flag).

## Frontend (React + TypeScript + Vite)

Feature-based (mirrors backend modules), not type-based (`components/`, `hooks/` globally) — co-locating by feature keeps a module's UI, API client, and hooks together and deletable as a unit.

```
frontend/
  src/
    app/
      router.tsx                 React Router route tree
      queryClient.ts              TanStack Query client config
      providers.tsx               AuthProvider, OrganizationProvider (active-org context)
    features/
      auth/
        api.ts                    typed fetch functions
        hooks.ts                  useLogin, useRegister, useMe
        pages/                    LoginPage, RegisterPage
      organizations/
        api.ts  hooks.ts  pages/  components/
      projects/
      issues/
        api.ts  hooks.ts
        components/               IssueCard, IssueBoard, IssueDetailPanel
        pages/                    IssueListPage, IssueDetailPage
      sprints/
      collaboration/              comments UI
      notifications/
      analytics/                  dashboard charts
      ai-assistant/                AI suggestion panels, accept/reject UI
      settings/
    components/ui/                shared design-system primitives (buttons, dialogs) — generated/owned via the component library, not feature-specific
    lib/
      apiClient.ts                 axios/fetch wrapper: base URL, credentials, XSRF header wiring, active-org header injection, 401/409 interceptors
      validation/                  shared zod schemas reused between forms and (optionally) generated types
    types/
      api.ts                       generated or hand-maintained types mirroring API Resources
    test/
      setup.ts
  index.html
  vite.config.ts
  tailwind.config.ts
  .env.example
```

`features/<name>/api.ts` is the only place that calls `apiClient` for that feature — components never call fetch/axios directly, and TanStack Query hooks in `hooks.ts` are the only consumer of `api.ts`, which keeps query keys centralized and cache invalidation predictable.

# 02 — Functional & Non-Functional Requirements

## Functional requirements (FR)

### Authentication & Users
- FR-1: Users register with email/password; passwords hashed with bcrypt (Laravel default, cost 12).
- FR-2: Users authenticate via Laravel Sanctum SPA cookie session (not personal access tokens, for the first-party frontend).
- FR-3: A user account is global; organization membership is a separate join, so one login grants access to multiple orgs.
- FR-4: Email verification required before a user can create or join an organization.
- FR-5: Password reset via signed, expiring token link.

### Organizations & Multi-Tenancy
- FR-6: Any authenticated, verified user can create an organization and becomes its Owner.
- FR-7: All tenant-scoped resources (projects, issues, sprints, comments, labels, etc.) carry an `organization_id` and are inaccessible to users without active membership in that organization.
- FR-8: Switching the active organization in the UI changes the scoping context for all subsequent API calls (passed explicitly, not inferred from "last used" state on the server — see FR-30).

### Team Management & Invitations
- FR-9: Owners/Admins invite users by email; invite creates a pending `organization_invitations` row with an expiring signed token.
- FR-10: Accepting an invite creates an `organization_members` row with the assigned role.
- FR-11: Owners/Admins can change a member's role or remove them (except removing the last Owner).

### RBAC
- FR-12: Organization-level roles: Owner, Admin, Member, Viewer (ordered by privilege).
- FR-13: Project-level membership can further restrict visibility: a project may be marked "restricted" so only explicit project members (plus org Owners/Admins) can access it.
- FR-14: All authorization decisions are enforced via Laravel Policies/Gates server-side; the frontend only hides UI affordances as a UX convenience.

### Projects
- FR-15: A project belongs to exactly one organization. CRUD restricted to org Admin/Owner (create) and project members (update, per policy).
- FR-16: A project has a key/slug (e.g. `ENG`) used for human-readable issue codes (`ENG-123`).

### Tasks & Issues
- FR-17: An issue belongs to exactly one project. Fields: title, description (markdown), status, priority, type (task/bug/story/epic), assignee, reporter, labels, due date, estimate.
- FR-18: Issues support subtasks (parent/child issue relationship) and typed dependencies (blocks / is blocked by / relates to).
- FR-19: Status and priority are enum-like reference tables scoped per-organization default set, not hardcoded strings, to allow per-org customization later without a migration.

### Sprints
- FR-20: A sprint belongs to a project, has start/end dates and a status (planned/active/completed).
- FR-21: Issues are assigned to at most one active sprint at a time; moving an issue between sprints is logged in the activity log.
- FR-22: Closing a sprint snapshots its scope (which issues were in/out, completed/incomplete) for burndown/velocity reporting — this snapshot is immutable once written.

### Comments & Collaboration
- FR-23: Comments are threaded one level deep (comment + replies), support markdown and @mentions.
- FR-24: @mentions trigger a notification to the mentioned user if they have access to the resource.

### Notifications
- FR-25: Notification events: assignment, mention, status change, comment on watched issue, due-date approaching, sprint start/close.
- FR-26: Notifications are persisted (so a notification center/inbox works) and optionally emailed (queued job, user-configurable per event type).

### Activity Logs
- FR-27: Every mutating action on an issue (status, assignee, priority, sprint, labels) writes an immutable activity log entry with actor, before/after, and timestamp.

### Dashboard & Analytics
- FR-28: Analytics (issues by status, velocity, burndown, workload per member) are computed from live queries or materialized summary tables refreshed on a schedule — never from hardcoded/fixture numbers.

### AI Assistant
- FR-29: AI features: generate/expand a task description, break a task into subtasks, summarize project progress, flag at-risk/delayed items, suggest a priority. All AI output is a *suggestion* the user must accept/edit before it's persisted — the AI never writes directly to core tables.

### Settings
- FR-30: Organization settings (name, default issue statuses/priorities, notification defaults) editable by Owner/Admin. The "active organization" is a client-side concept sent explicitly per request (header or route param), not server session state — this is what keeps multi-org access stateless and cache-friendly.

## Non-functional requirements (NFR)

| ID | Requirement |
|---|---|
| NFR-1 | **Isolation**: a user must never retrieve another organization's data through any endpoint, including via ID enumeration. Enforced by policy + global query scope, verified by automated tests per module. |
| NFR-2 | **Performance**: list endpoints (issues, projects) paginated, p95 < 300ms under seeded dev-scale data (10k issues) on local Docker. |
| NFR-3 | **Availability of AI features is non-blocking**: if the AI provider is down/slow/rate-limited, the rest of the app functions normally; AI UI degrades to a disabled/"unavailable" state. |
| NFR-4 | **Auditability**: activity logs are append-only; no hard-delete of activity log rows via the API. |
| NFR-5 | **Testability**: every module ships with policy tests (authorization) and at least one cross-tenant isolation test. |
| NFR-6 | **Observability**: structured logging for AI calls (provider, latency, success/failure) and queue job failures. |
| NFR-7 | **Portability**: the entire stack runs via `docker compose up` with no required host-installed PHP/Node/Postgres. |
| NFR-8 | **Secrets**: no API keys or credentials committed; all via `.env`, documented in `.env.example`. |
| NFR-9 | **Accessibility**: frontend interactive components use the component library's accessible primitives (keyboard nav, ARIA) rather than custom unstyled divs. |
| NFR-10 | **Maintainability**: no module reaches into another module's internals; cross-module interaction goes through a Service class or an Event, never a raw cross-module Eloquent query chain. |

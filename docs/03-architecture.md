# 03 — System Architecture

## 1. Style: Modular Monolith

A single Laravel application, deployed as one unit, internally organized into **domain modules** with hard boundaries enforced by convention + static review (not by network calls — no microservices). This is the right tradeoff for a portfolio project: it demonstrates clean domain boundaries and separation of concerns without the operational cost (service discovery, distributed transactions, N deployables) that would be overengineering here and would actually *hurt* the "production-quality, maintainable" goal by adding incidental complexity unrelated to the product.

**Rule:** Module A may depend on Module B's public Service/Action classes and emitted Events. Module A may **never** query another module's Eloquent models directly or reach into its internal classes. This is what keeps the monolith "modular" rather than a ball of mud, and is what would let it be split into services later if ever needed — without that ever being a goal in itself.

## 2. Module boundaries and responsibilities

| Module | Owns (tables) | Responsibility | Depends on |
|---|---|---|---|
| **Auth** | `users`, `password_reset_tokens`, `personal_access_tokens` | Registration, login/logout, email verification, password reset | — |
| **Organizations** | `organizations`, `organization_members`, `organization_invitations` | Tenant lifecycle, membership, invitations | Auth |
| **RBAC** | `roles`, `permissions` (or enum-backed if static) | Role definitions, permission checks (as Policies, not a table-driven engine for v1 — see §5) | Organizations |
| **Projects** | `projects`, `project_members` | Project CRUD, project-level membership/visibility | Organizations, RBAC |
| **Issues** | `issues`, `issue_labels`, `labels`, `issue_dependencies` | Issue CRUD, subtasks (self-referencing), dependencies, labels | Projects |
| **Statuses/Priorities** | `issue_statuses`, `issue_priorities` | Per-org configurable reference data | Organizations |
| **Sprints** | `sprints`, `sprint_issues`, `sprint_snapshots` | Sprint lifecycle, scope snapshot on close | Projects, Issues |
| **Collaboration** | `comments`, `mentions` | Threaded comments, @mentions | Issues (polymorphic target) |
| **Notifications** | `notifications` | Fan-out on domain events, read/unread state | listens to events from all modules |
| **Activity Log** | `activity_logs` | Append-only audit trail | listens to events from all modules |
| **Analytics** | (reads other modules' tables; optional `analytics_snapshots`) | Aggregation queries, dashboard data | Projects, Issues, Sprints |
| **AI Assistant** | `ai_requests` | Provider-agnostic AI orchestration, validation, logging | Issues, Projects (read-only context) |
| **Settings** | `organization_settings` | Per-org configuration | Organizations |

Cross-module communication happens two ways:
1. **Synchronous service call** when Module A needs an immediate answer from Module B (e.g. Issues module asks Projects' `ProjectMembershipService::isMember()` before assigning an issue).
2. **Domain events** when Module A causes a side effect in others (e.g. `IssueStatusChanged` event → Notifications module's listener creates a notification; Activity Log module's listener writes the audit row). This is why Notifications/Activity Log have no inbound dependencies in the table above — they are purely reactive.

## 3. Multi-tenancy strategy

**Chosen approach: shared database, shared schema, row-level tenant scoping via `organization_id` + a mandatory Eloquent global scope + policy enforcement.**

Rejected alternatives and why:
- *Database-per-tenant*: strongest isolation, but wrong tradeoff here — operationally heavy (migrations ×N tenants, connection pooling complexity) for a portfolio app with no real multi-region/compliance driver. Also makes cross-org platform features (future admin tooling) harder.
- *Schema-per-tenant (Postgres schemas)*: middle ground, but adds real migration/connection complexity for a benefit (stronger isolation) that a well-tested global scope + policy layer already delivers for this threat model.

**Mechanics:**
- Every tenant-scoped model uses a `BelongsToOrganization` trait that:
  - Registers a global scope filtering on `organization_id = current tenant context`.
  - Auto-fills `organization_id` on creation from the tenant context.
- **Tenant context** is resolved per-request from an explicit `X-Organization-Id` header (or `{organization}` route-model-bound slug for web routes), validated against the authenticated user's active memberships *before* the scope is applied — never trusted blindly. This is what makes FR-30 (stateless active-org) work and avoids a footgun where server session state silently leaks across tabs/orgs.
- **Defense in depth** beyond the global scope (because a global scope alone is one bug away from a cross-tenant leak):
  1. Every Policy's `view`/`update`/`delete` methods independently re-check `$model->organization_id === $user->activeOrganizationId()`.
  2. Route-model binding resolves nested resources through their parent (e.g. an issue is always fetched as `projects/{project}/issues/{issue}`, and a dedicated check confirms the issue's `project_id` actually belongs to that project) — prevents ID-swap attacks across projects within different orgs.
  3. An automated test suite module ("tenant isolation tests") asserts, for every tenant-scoped resource, that User B in Org B gets a 403/404 (not data) for every Org A resource ID — see [10-testing-strategy.md](10-testing-strategy.md).
- **Database-level backstop**: foreign keys from every tenant table to `organizations.id` with `ON DELETE CASCADE`, so an org's full data footprint is enumerable and prunable; a nightly CI query checks no orphaned rows exist without a valid `organization_id`.

## 4. Request lifecycle (Controllers / Services / Models / etc.)

- **Routes** (`routes/api.php`, versioned) → thin, just map verb+path to a Controller action.
- **Middleware**: `auth:sanctum` → `EnsureEmailIsVerified` → `ResolveTenantContext` (reads header, validates membership, binds `Tenant` into the container) → route-specific `can:` middleware for simple checks.
- **Form Requests** own all input validation and *simple* authorization gates (`authorize()` delegates to a Policy); controllers never hand-roll validation.
- **Controllers** are intentionally thin: resolve the Form Request, call exactly one Service/Action method, return an API Resource. No business logic in controllers.
- **Services / Actions**: one Action class per use-case-sized operation (e.g. `CreateIssueAction`, `MoveIssueToSprintAction`) under each module's `Actions/` dir; a `Service` class groups related read/query logic (e.g. `ProjectMembershipService`). Actions are where transactions, event dispatch, and cross-module calls happen.
- **Models** (Eloquent): data + relationships + the tenant scope trait + light query scopes (`Issue::openInSprint($sprint)`). No business logic beyond simple accessors.
- **Policies**: one per tenant-scoped model, the single source of truth for "can this user do X to this resource."
- **API Resources**: shape the JSON response; never leak internal/other-org foreign keys.
- **Jobs**: queued (Redis) work — AI calls, email notifications, sprint-close snapshotting, analytics refresh.
- **Events/Listeners**: domain events (`IssueCreated`, `IssueStatusChanged`, `CommentPosted`, `SprintClosed`) decouple the module that causes a change from the modules that react to it (Notifications, Activity Log, Analytics cache invalidation).
- **Middleware** also covers: rate limiting (`throttle:api`, stricter on AI endpoints), and tenant resolution above.

## 5. RBAC implementation note

For v1, roles are a fixed enum (`owner`, `admin`, `member`, `viewer`) stored on `organization_members.role`, not a fully dynamic permissions table — a configurable permission matrix is real complexity with no near-term product requirement driving it (no custom roles in scope per [01-prd.md](01-prd.md)). Laravel **Gates** define the few cross-cutting checks (`manage-members`, `manage-billing-free-settings`); **Policies** define per-resource checks and consult the member's role + project membership. If custom roles become a real requirement later, the role enum becomes a `permissions` jsonb column on a `roles` table — the Policy call sites don't change, only what they consult.

## 6. Why these boundaries and not others

- Statuses/Priorities are split out from Issues because they're organization-level configuration, reused across projects — keeping them in Issues would blur "what defines an issue" with "what an org has customized."
- Analytics has no owned write tables for v1 (only reads), because materialized/cached aggregates are an optimization to add once real query costs are measured (NFR-2), not a default — avoids overengineering a caching layer before there's a measured need.
- AI Assistant depends only on read access to Issues/Projects and never writes directly to those tables — see [08-ai-architecture.md](08-ai-architecture.md) for why (validation + "AI never silently mutates your data" is a product trust requirement, FR-29).

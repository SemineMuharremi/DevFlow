# 09 — Development Roadmap

**Status (2026-11-30):** Phase 2 (backend, modules A–K) and Phase 3 (frontend + AI integration) are both complete. Backend: 99/99 tests passing (94 from Phase 2 + 5 added during Phase 3 for two real integration gaps found and fixed — see docs/12). Frontend: full React/TypeScript SPA covering every module — auth, organizations, projects, issues (Kanban + list), sprints, collaboration (comments/notifications/activity), analytics, AI assistant, settings — integrated against the real API with no mocked/hardcoded production data. 25/25 frontend tests passing (auth flows, route protection, org switching, role-based UI, project/issue operations, AI interactions). See [13-openapi.yaml](13-openapi.yaml) for the implementation-accurate API reference. Not yet built: WebSocket/Reverb live updates, full Postgres-parity CI tier, GitHub integration (stretch items, intentionally deferred per docs/12).

Milestones are sequenced so every milestone after M0 produces a demoable, working slice — no "big bang" integration at the end.

## Milestone 0 — Environment & scaffolding
- Initialize git repository, `.gitignore`, license.
- Docker Compose: `php-fpm` (or Laravel's own dev server for simplicity) + `nginx` + `postgres` + `redis` + `node` (frontend dev container or just host Node, since Node is already available locally).
- Laravel app skeleton (`composer create-project laravel/laravel backend`), Sanctum installed, base `.env.example`.
- Vite + React + TS + Tailwind frontend skeleton.
- GitHub Actions: CI pipeline stub (lint + install, no tests yet — tests arrive with each module).
- **Exit criteria**: `docker compose up` boots backend reachable at `/api/v1/health` returning 200, frontend dev server boots, CI pipeline green on an empty-ish repo.

## Milestone 1 — Auth, Organizations, RBAC foundation
- `users`, `organizations`, `organization_members`, `organization_invitations` migrations + models.
- Register/login/logout/email verify/password reset.
- Create organization, invite/accept flow, role assignment, member management.
- Tenant context middleware + `BelongsToOrganization` trait + base Policies.
- Isolation test suite scaffolding (the pattern every later module's tests will follow).
- Frontend: auth pages, organization switcher, protected routing.
- **Exit criteria**: two separate users can each create an org, invite each other to a third org, and cross-org data access attempts return 403/404 in automated tests.

## Milestone 2 — Projects & reference data
- Projects CRUD + membership + restricted-project visibility.
- Per-org statuses/priorities/labels CRUD with sane seeded defaults on org creation.
- Frontend: project list/detail, settings for statuses/priorities/labels.
- **Exit criteria**: a project can be created with default statuses auto-seeded; project-level restriction correctly hides it from non-members in both API and UI.

## Milestone 3 — Issues core
- Issues CRUD, subtasks (parent/child), dependencies, labels pivot.
- Activity log module (listens to issue events).
- Frontend: issue list (filter/sort), issue detail, subtask/dependency UI.
- **Exit criteria**: full issue lifecycle works end-to-end with activity log entries verifiable per change.

## Milestone 4 — Sprints
- Sprint CRUD, start/close lifecycle, sprint_issues history tracking, snapshot-on-close.
- Burndown/velocity read endpoints.
- Frontend: sprint board (backlog → sprint drag-or-assign), burndown chart.
- **Exit criteria**: closing a sprint produces an immutable snapshot; velocity endpoint returns correct data across 2+ closed sprints in seeded data.

## Milestone 5 — Collaboration & Notifications
- Comments (threaded one level) + mentions.
- Notifications module reacting to the events emitted since M1 (assignment, mention, status change, due date, sprint events).
- Email channel for notifications (queued).
- Frontend: comment thread UI, notification inbox/bell.
- **Exit criteria**: commenting with an @mention creates a notification and (if enabled) sends an email, observable in a local mail catcher (e.g. Mailpit in Docker Compose).

## Milestone 6 — Dashboard & Analytics
- Org-level and project-level analytics endpoints (status breakdown, workload, velocity).
- Frontend dashboard with charts.
- **Exit criteria**: dashboard numbers are verified against hand-computed values from seeded fixture data (no hardcoded demo numbers).

## Milestone 7 — AI Assistant
- `AiProvider` contract + one concrete provider implementation + config-driven swap.
- All five AI features (describe, breakdown, summary, risk flags, priority suggestion) with sync/async split per [08-ai-architecture.md](08-ai-architecture.md).
- Output validation, `ai_requests` logging, circuit breaker.
- Frontend: AI suggestion panels with explicit accept/edit/reject, degraded-state UI when unavailable.
- **Exit criteria**: integration tests cover success, invalid-response, timeout, and provider-unavailable paths without ever touching core tables on failure; manually verified the app works fully with `AI_PROVIDER_API_KEY` unset.

## Milestone 8 — Hardening & polish
- Full tenant-isolation test sweep across every module (NFR-1).
- Rate limiting tuned and tested; security headers (CSP, etc.) verified.
- Accessibility pass on core flows (NFR-9).
- CI: full test suite + `composer audit` + `npm audit` gating merges.
- README, setup docs, demo seed data for a convincing portfolio walkthrough.
- **Exit criteria**: a fresh clone + `docker compose up` + seed command produces a fully navigable demo in under ~10 minutes, with CI green and no known cross-tenant leak.

## Stretch (post-v1, only if time remains)
- WebSocket/broadcast-based live updates (Laravel Reverb or Pusher-compatible).
- Full-text search via Postgres `tsvector`.
- Basic GitHub integration (link a commit/PR to an issue).

## Sequencing risk note

Docker/PHP toolchain is unverified on this machine ([README.md](README.md) environment notes) — Milestone 0's exit criteria is intentionally the first thing validated, before any product code, so toolchain problems are caught in isolation rather than discovered mid-feature.

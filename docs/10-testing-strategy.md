# 10 — Testing Strategy

## Backend (Pest, on top of PHPUnit — chosen for more readable test code; see [12-decisions-and-risks.md](12-decisions-and-risks.md) for the explicit approval point)

| Layer | What's tested | Example |
|---|---|---|
| **Unit** | Actions/Services in isolation, pure logic (e.g. sprint snapshot shape, dependency cycle rejection) | `CloseSprintActionTest` asserts snapshot jsonb shape |
| **Feature** | Full HTTP request → response per endpoint, including validation errors | `POST /issues` with missing title → 422 with expected error key |
| **Policy** | Every Policy method tested for every role (Owner/Admin/Member/Viewer) × every action | `IssuePolicyTest::member_cannot_delete_issue_in_restricted_project_they_are_not_in` |
| **Tenant isolation (dedicated suite)** | For every tenant-scoped resource: User B (Org B) requesting Org A's resource ID gets 403/404, never data | Parametrized test run across Projects, Issues, Sprints, Comments, Labels, Statuses |
| **Integrity** | DB-level invariants | Assert no `issues` row has `organization_id` mismatched with its `projects.organization_id` |
| **Event/Listener** | Domain events trigger the right reactive side effects | `IssueStatusChanged` → activity log row written + notification created when assignee differs from actor |
| **AI integration** | `AiAssistantService` against a **fake provider** (no real API calls in CI) covering: success, malformed/invalid JSON response, timeout, provider-unavailable (circuit breaker open) | Never hits a real AI API key in automated tests — costs money and is flaky |
| **Queue jobs** | Dispatched with `Queue::fake()` where only dispatch matters; a smaller set run against a real Redis-backed queue in CI to verify actual execution | |

**Coverage expectation**: every module ships Feature + Policy tests before being marked done (see [11-definition-of-done.md](11-definition-of-done.md)); no fixed % coverage target chased for its own sake — meaningful tenant-isolation and policy coverage matters more than a number.

## Frontend (Vitest + React Testing Library)

| Layer | What's tested |
|---|---|
| **Component** | Rendering + interaction for feature components (e.g. IssueBoard renders columns from status data, drag triggers the right mutation call) |
| **Hooks** | TanStack Query hooks tested with a mock server (MSW — Mock Service Worker) so API contracts are exercised without a live backend |
| **Forms** | Validation schema (zod) + submit behavior, including server-error mapping to field errors |
| **Auth/routing** | Protected routes redirect unauthenticated users; organization-switch updates the active-org header used by subsequent requests |

No snapshot-testing of full-page markup (brittle, low signal); prefer behavior assertions (`getByRole`, user-event interactions).

## API integration testing

A small Postman/Newman or `.http`-file based smoke suite (or Pest's own HTTP test client reused as "integration" tier) runs against a fully Dockerized stack in CI as a final gate — exercises the real Postgres/Redis, not SQLite-in-memory, to catch anything the unit-level DB (likely SQLite for speed) masks (e.g. Postgres-specific constraints, jsonb behavior).

**Backend test DB choice**: SQLite in-memory for fast Feature/Unit tests; a separate CI job runs the same Feature suite against real Postgres (via the Docker Compose service) to catch dialect differences before merge — this is the explicit answer to "don't let SQLite hide a Postgres bug."

## CI pipeline (GitHub Actions)

1. Lint (PHP: Pint; JS/TS: ESLint + Prettier check; both fail the build on violation).
2. Backend: `composer install` → Pest suite against SQLite → Pest suite against Postgres service container → `composer audit`.
3. Frontend: `npm ci` → typecheck (`tsc --noEmit`) → Vitest suite → `npm audit`.
4. Build check: frontend `vite build` succeeds; backend `php artisan config:cache` / route list succeeds (catches DI/config errors not covered by tests).
5. All four must pass before merge (branch protection).

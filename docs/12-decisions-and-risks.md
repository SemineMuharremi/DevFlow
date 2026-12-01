# 12 — Architectural Review: Decisions Requiring Approval & Open Risks

## Summary

The blueprint across [01](01-prd.md)–[11](11-definition-of-done.md) is internally consistent: modular monolith boundaries map directly onto the database schema's foreign-key structure, the multi-tenancy strategy has a named rejection rationale for its alternatives, and the AI layer is structurally prevented from bypassing normal authorization. The biggest unverified assumption is the local toolchain (below).

## Decisions made on your behalf — flag if you disagree

1. **Modular monolith, not microservices** — per [03-architecture.md](03-architecture.md) §1. Reasoning: matches "production-quality, maintainable," avoids distributed-systems overhead with no product requirement driving it.
2. **Shared-schema multi-tenancy with row-level scoping**, not DB-per-tenant or schema-per-tenant — [03-architecture.md](03-architecture.md) §3.
3. **Fixed role enum**, not a dynamic permissions table, for v1 RBAC — [03-architecture.md](03-architecture.md) §5. **Corrected during implementation (2026-11-24)**: the actual role set is Owner/Admin/Project Manager/Developer/Viewer (5 roles, ranked in that order), matching the Phase 2 brief's explicit RBAC requirement rather than this doc's original 4-role draft (Owner/Admin/Member/Viewer). "Member" was never a precise enough role for the module-level permission checks Phase 2 needed (e.g. "who can create a project" vs. "who can create an issue").
4. **Sanctum SPA cookie-session auth**, not token-based bearer auth, for the first-party frontend — avoids localStorage token XSS exfiltration risk ([07-security.md](07-security.md)).
5. **AI never writes directly to core tables** — every AI feature returns a suggestion requiring an explicit human-initiated write ([08-ai-architecture.md](08-ai-architecture.md) §4). This is a product-trust decision, not just a technical one.
6. **No real-time (WebSocket) updates in v1** — polling via TanStack Query is sufficient; real-time is a stretch goal ([01-prd.md](01-prd.md) §3, [09-roadmap.md](09-roadmap.md)).
7. **No custom workflow/status-pipeline builder in v1** — statuses are per-org configurable but the pipeline logic (what status can follow what) is not enforced/configurable in v1, to avoid building a workflow engine with no concrete requirement for it yet.
8. **Plain PHPUnit, not Pest** — **corrected 2026-11-24**: Pest's Laravel plugin (`pestphp/pest-plugin-laravel`) has no release compatible with Laravel 13 yet (every version's `laravel/framework` constraint tops out below `^13.0`, confirmed via Composer's conflict resolution when the install was attempted). Rather than downgrade Laravel to force Pest compatibility, backend tests use Laravel's default PHPUnit setup — allowed by the original Phase 1 brief ("PHPUnit or Pest"), and [10-testing-strategy.md](10-testing-strategy.md)'s references to Pest syntax should be read as PHPUnit's `Tests\TestCase`-based equivalent.
9. **Component library and form library**: shadcn/ui (Radix-based) + react-hook-form + zod — confirmed.

## Open risks

| Risk | Detail | Mitigation / owner |
|---|---|---|
| **Local toolchain unverified** | No PHP, Composer, Docker CLI, or `psql` found on PATH during environment inspection. Decision: install Docker Desktop with the existing WSL2 Ubuntu distro as backend. | Milestone 0's first task is literally "does `docker compose up` work on this machine" — validated before any product code is written, so a toolchain problem is caught cheaply. |
| **`issues.organization_id` denormalization** | A deliberate redundant column for query/policy performance; if the sync logic (observer/trigger) has a bug, isolation could silently weaken. | Mitigated by the dedicated integrity test in [10-testing-strategy.md](10-testing-strategy.md) asserting consistency; still worth you knowing this tradeoff exists rather than discovering it later. |
| **AI provider cost/availability during development** | Real API calls cost money and real provider outages would block manual testing of Milestone 7. | Tests use a fake provider (never hit real APIs in CI); manual/dev testing against a real provider should use a cheap/free-tier model and a low per-feature token budget — confirm which provider/account you want wired up when Milestone 7 starts. |
| **Scope size vs. "junior/mid portfolio project" timeline** | Fifteen modules with full RBAC + AI + testing is a substantial build; if the timeline is tight, something should be cut deliberately rather than every module ending up half-done. | Roadmap is sequenced so each milestone is independently demoable — if time runs out, the project is still presentable after Milestone 4 or 5 rather than broken everywhere. Flag early if you want to pre-commit to a cut line. |
| **`per_page` and filter allow-lists need to stay in sync with frontend** | If the API spec's allowed filter/sort keys drift from what the frontend actually sends, failures surface as silent 422s. | DoD checklist item requires the spec doc be updated in the same PR as any deviation — keeps it from rotting. |

## Decisions confirmed (2026-11-22)

1. **Docker**: Docker Desktop with WSL2 backend, using the existing Ubuntu distro — **superseded 2026-11-24**, see below.
2. **Frontend libraries**: shadcn/ui + react-hook-form + zod.
3. **Git**: initialize git locally now; GitHub remote deferred until the CI milestone needs it.

## Superseded decision: local toolchain without Docker/installers (2026-11-24)

At the start of Phase 2, Docker Desktop had not actually been installed, and WSL2's `sudo` requires an interactive password this agent can't supply — so `docker compose up` was not available. Rather than block implementation on an admin install, the backend now runs on a **zero-install portable toolchain** for local development:

- **PHP 8.3.37** — the official Windows zip build (not an installer), extracted to `.tools/php/`, with `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`, `gd` enabled in `.tools/php/php.ini`. No admin rights used.
- **Composer 2.11.3** — the single-file `composer.phar`, at `.tools/composer.phar`.
- Wrapper scripts `.tools/bin/php` and `.tools/bin/composer` so commands read naturally (`.tools/bin/composer install`, etc.).
- `.tools/` is gitignored — every contributor fetches their own copy; it is not a project dependency, just this session's path to a working PHP.

**Database/cache/queue for local dev**: SQLite (file-based, zero-server) instead of PostgreSQL, and Laravel's `database`/`sync` drivers instead of Redis, for local development and the automated test suite. This is a *local development convenience only* — it does not change the approved architecture:
- The schema in [04-database-schema.md](04-database-schema.md) was designed to be SQLite-compatible (no Postgres-only types used in a way SQLite can't represent — `jsonb` maps to Laravel's portable `json` column type, partial unique indexes are supported by both engines, check constraints work in both).
- Production and any Docker-based environment still target **PostgreSQL + Redis** exactly as specified in [03-architecture.md](03-architecture.md); `config/database.php` and `config/queue.php`/`config/cache.php` stay driver-agnostic via `.env`, so switching back to Postgres/Redis the moment Docker is available is a config change, not a code change.
- **Known gap this introduces**: [10-testing-strategy.md](10-testing-strategy.md)'s "SQLite for fast tests, then re-run against real Postgres in CI" two-tier strategy currently only has its SQLite tier runnable locally. The Postgres-parity tier is deferred until Docker (or a real Postgres instance) is available — tracked as an open risk below, not silently dropped.

## Phase 2 completion notes (2026-11-25)

All eleven backend modules (A–K) are implemented with 94/94 tests passing. A few deliberate, disclosed deviations from the original plan:

- **AI features run synchronously, not via queued jobs**, despite [08-ai-architecture.md](08-ai-architecture.md) §3 specifying async for project summary and risk flags. Reasoning: the sync/async split is a latency optimization for a real provider under real load; with no real provider traffic to optimize for in this build, adding queue-polling plumbing (`202 Accepted` + `GET /ai/requests/{id}` polling loop) for every caller would be complexity with no present payoff — avoided per the brief's own "avoid overengineering" instruction. The `ai_requests` log, circuit breaker, and output-validation trust boundary are all still fully implemented as specified; only the dispatch mechanism differs. Revisit if/when a real provider is wired up and latency is actually observed to be a problem.
- **Background jobs are used for notifications**, not for AI, per the note above — `SendNotificationJob` (queued) handles mention and issue-assignment notifications, satisfying the "queue usage for notifications/expensive ops" requirement without forcing AI onto the same mechanism prematurely.
- **Analytics caching uses explicit per-entity invalidation** (`Cache::forget` on the exact keys affected by issue/project/sprint mutations), not cache tags — the local `database` cache driver (see toolchain note above) doesn't support tags; Redis in production would support tags, but the explicit-key approach is strictly more precise anyway (narrower invalidation blast radius) and needs no change when Redis is wired up.
- **Reference data (statuses/priorities/labels) management endpoints** use `{organization}` route-param scoping (like the existing Organizations module), not the `X-Organization-Id` header, since they're inherently org-admin actions rather than tenant-context-dependent reads — consistent with how `/organizations/{organization}/members` already worked.

See [13-openapi.yaml](13-openapi.yaml) for the complete, implementation-accurate endpoint reference, generated from the real registered routes rather than written by hand from the plan.

## Phase 3 backend corrections (2026-11-29)

While integrating the frontend, found two real gaps between what Phase 2 shipped and what Phase 3's screens need. Both are additive (no existing behavior changed) and documented here rather than faked in the frontend, per the Phase 3 brief:

1. **No way to list an issue's existing dependencies.** Phase 2 shipped `POST`/`DELETE` for issue dependencies but no `GET` — the frontend would have had no way to render or remove them without one. Added `GET /projects/{project}/issues/{issue}/dependencies`, returning both directions (`outgoing`: issues this one depends on; `incoming`: issues that depend on this one), each with a lightweight embedded issue summary (id/code/title) rather than a full `IssueResource`. Covered by two new tests.
2. **No org-wide activity feed.** The Dashboard and Collaboration screens both need a "recent activity" view, but `activity_logs` only had a per-issue read path. Added `GET /organizations/{organization}/activity` (member-only, tenant-isolated) as a thin read over the existing table — no new writes. `ActivityLogResource` also now exposes `subject_type`/`subject_id` (additive) so the frontend can link each entry back to its issue. Covered by three new tests.

99/99 backend tests passing after both. Documented in `docs/13-openapi.yaml`.

## Phase 4 — audit, security, performance, deployment prep (2026-11-30)

A full-application audit pass (bugs, security, duplication, performance, missing tests, Docker/CI config, README/portfolio material) per the Phase 4 brief. Findings and fixes, not just a clean bill of health:

**Fixed:**
1. **5 vulnerable transitive dependencies** — `composer audit` flagged CVEs in `symfony/mailer`, `symfony/mime`, `symfony/routing`, `symfony/var-dumper`, `symfony/http-foundation`/`http-kernel` (all pulled in transitively, not direct `composer.json` requirements). Fixed via `composer update symfony/mailer symfony/routing symfony/http-kernel --with-all-dependencies`. `composer audit` now reports no advisories. Full test suite re-run after the bump (no regression).
2. **N+1 query in `OrganizationResource`** — serializing the organization list issued one extra `roleIn()` query per organization instead of reading the role already present on the `belongsToMany` pivot. Fixed by reading `$this->pivot?->role` first, falling back to the query only where no pivot is loaded (the single-resource show/update responses). Regression test added asserting zero extra queries for the list path.
3. **`.env.example` defaulted `APP_DEBUG=true`** — a real production-safety footgun if ever copied as-is into a prod environment. Changed the example's default to `false`, with a comment explaining to flip it locally for verbose errors.

**Reviewed and found already correct (no change needed):** tenant isolation (global scope + independent Policy re-check on every module, confirmed via direct code read of each Policy, not assumed), mass assignment (`#[Fillable]` allow-lists present on every model), raw SQL usage (zero instances of user input interpolated into a raw query string), XSS surface (zero `dangerouslySetInnerHTML` usages in the frontend), rate limiting (separate named limiters already existed for general/auth/AI traffic from Phase 2), secrets in the repo (none found).

**Written, not run (no Docker available in this environment):**
- `backend/Dockerfile` (3-stage: composer vendor → php-fpm app → nginx webserver), `backend/docker/{nginx.conf,entrypoint.sh}`, `backend/.dockerignore`
- `frontend/Dockerfile` (2-stage: node build → nginx runtime), `frontend/nginx.conf`, `frontend/.dockerignore`
- Root `docker-compose.yml` (postgres, redis, app, nginx, queue worker, frontend — with health checks gating startup order) and root `.env.example`
- `.github/workflows/ci.yml` (backend: composer install, `composer audit`, `php artisan test`; frontend: `npm ci`, `npm audit`, `tsc -b`, lint, test, build)

These were reviewed carefully against known failure modes (multi-stage build `target:` ordering, nginx needing the bundled `public/` directory rather than a storage-volume mount, the queue container skipping the migrate-on-boot entrypoint step to avoid a duplicate-migration race with the `app` container) but have **not been executed against a real Docker daemon or CI runner**. Treat as unverified configuration until run.

**Test counts at the end of Phase 4**: backend 100/100 (99 from Phase 3 + 1 new N+1 regression test), frontend 29/29 (unchanged from Phase 3).

## Still open

- **Postgres-parity test tier unverified** — see above. Revisit once Docker Desktop is installed or a Postgres instance becomes reachable.
- **AI provider for actual (non-test) development**: which provider/account should `AI_PROVIDER_API_KEY` point at? Tests use a fake provider regardless (see [10-testing-strategy.md](10-testing-strategy.md)), so this doesn't block implementation.
- **Docker Compose stack and GitHub Actions CI are unverified** — written and reviewed, never run. See Phase 4 notes above.
- **Not deployed to a live environment** — no hosting accounts available in this environment; see the root [README.md](../README.md#deployment) for the intended hosting plan.

Milestone 0 (scaffolding) can begin now.

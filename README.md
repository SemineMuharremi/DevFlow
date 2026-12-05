# DevFlow

A multi-tenant project & issue tracking platform (Linear/Jira/ClickUp-style) with an AI assistant, built as a complete full-stack portfolio project: Laravel 13 API backend + React 19/TypeScript frontend.

> **Status:** Backend 100/100 tests passing · Frontend 29/29 tests passing · Docker/CI configs written but not yet run in a real container runtime (see [Known limitations](#known-limitations)).

## Table of contents

1. [Project overview](#project-overview)
2. [Problem statement](#problem-statement)
3. [Main features](#main-features)
4. [Technology stack](#technology-stack)
5. [Architecture overview](#architecture-overview)
6. [Database schema](#database-schema)
7. [Screenshots](#screenshots)
8. [Installation](#installation)
9. [Environment configuration](#environment-configuration)
10. [Running with Docker](#running-with-docker)
11. [Testing](#testing)
12. [API documentation](#api-documentation)
13. [AI integration](#ai-integration)
14. [Security considerations](#security-considerations)
15. [Deployment](#deployment)
16. [Known limitations](#known-limitations)
17. [Future improvements](#future-improvements)

## Project overview

DevFlow is a multi-tenant SaaS platform for software teams to plan, track, and ship work — organizations, projects, issues, sprints — with role-based access control and an AI assistant that drafts descriptions, breaks issues into subtasks, and suggests priorities. Every piece of data in the UI comes from the real API; there is no mocked or hardcoded production data.

It was built in four phases, each with its own planning, implementation, and verification pass: architecture & planning, backend, frontend, and a final audit/hardening/deployment-prep pass. The full phase-by-phase documentation lives in [`/docs`](docs/README.md).

## Problem statement

Issue trackers like Jira or Linear solve a real problem (coordinating work across a team) but are either heavyweight or require real multi-tenant infrastructure that most portfolio projects skip entirely — usually defaulting to a single-tenant CRUD app with no serious authorization model. DevFlow deliberately takes on the harder, more realistic version of this problem: **real organization-level data isolation, a five-tier role system enforced server-side, and a provider-agnostic AI layer that degrades gracefully when unavailable** — the kind of system design decisions that separate a tutorial project from one a hiring engineer would trust in production.

## Main features

- **Multi-tenant organizations** — a user can belong to several organizations, each with its own projects, members, and settings
- **Role-based access control** — Owner / Admin / Project Manager / Developer / Viewer, enforced by Laravel Policies on every action, not just hidden in the UI
- **Projects** — CRUD, membership, restricted-visibility projects
- **Issues** — full CRUD, subtasks, dependencies (with cycle detection), labels, per-org statuses/priorities, filtering/sorting/pagination, a Kanban board with drag-and-drop status changes, and a per-issue activity history
- **Sprints** — planning, start/close lifecycle, burndown chart, immutable close-time snapshot
- **Collaboration** — threaded comments (one level), @mentions, a notification inbox, and an organization-wide activity feed
- **Analytics** — real, DB-computed status breakdowns, workload distribution, overdue counts, and sprint velocity (cached with explicit invalidation, not stale fixture numbers)
- **AI Assistant** — generate a task description, suggest a priority, or break an issue into subtasks; every suggestion requires explicit human accept/discard before it touches real data
- **Light/dark theme**, responsive layout (desktop-first, usable down to mobile)

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3, Laravel 13, Sanctum (SPA cookie auth) |
| Backend testing | PHPUnit, feature + unit tests |
| Database | PostgreSQL (production/Docker) / SQLite (local dev, no-installer toolchain) |
| Cache / Queue | Redis (production/Docker) / database+sync drivers (local dev) |
| Frontend | React 19, TypeScript (strict), Vite |
| Frontend state/data | TanStack Query, React Hook Form, Zod |
| UI | Tailwind CSS v4, Radix UI primitives (shadcn/ui-style components), Recharts, @dnd-kit |
| Frontend testing | Vitest, React Testing Library |
| AI | Provider-agnostic service layer; OpenAI-compatible provider implementation, swappable via config with zero code changes |
| Infra | Docker, Docker Compose, GitHub Actions |

## Architecture overview

A modular monolith (not microservices — see [`docs/03-architecture.md`](docs/03-architecture.md) for the explicit tradeoff reasoning) organized into domain modules (`Auth`, `Organizations`, `Projects`, `Issues`, `Sprints`, `Collaboration`, `Analytics`, `Ai`) that only talk to each other through public Services/Actions and domain Events, never by reaching into another module's models directly.

```mermaid
flowchart TB
    subgraph Client
        FE["React SPA (Vite)"]
    end

    subgraph Backend["Laravel 13 API (modular monolith)"]
        MW["Auth (Sanctum) + Tenant-resolution middleware"]
        MODULES["Domain modules: Auth · Organizations · Projects\nIssues · Sprints · Collaboration · Analytics · Ai"]
        POLICY["Policies (per-module authorization)"]
        AI_SVC["AiAssistantService\n(provider interface + circuit breaker)"]
    end

    DB[("PostgreSQL\n(row-level tenant scoping)")]
    CACHE[("Redis\n(cache + queue)")]
    PROVIDER["AI Provider\n(OpenAI-compatible, swappable)"]

    FE -- "HTTPS, cookie session + CSRF" --> MW
    MW --> MODULES
    MODULES --> POLICY
    MODULES --> AI_SVC
    MODULES --> DB
    MODULES --> CACHE
    AI_SVC -- "only on explicit AI request" --> PROVIDER
    AI_SVC -. "no provider configured\n=> graceful 503, app still works" .-> MODULES
```

**Multi-tenancy**: shared database, shared schema, row-level `organization_id` scoping. Every tenant-scoped model carries a `BelongsToOrganization` trait (an Eloquent global scope, layer 1) *and* every write/read action is independently re-checked by a Policy against the resource's actual `organization_id` (layer 2) — so a single bug in either layer alone cannot leak data across organizations. This defense-in-depth approach is tested explicitly: every module has a dedicated tenant-isolation test suite asserting cross-organization access is rejected.

Full write-up: [`docs/03-architecture.md`](docs/03-architecture.md).

## Database schema

14 core tables (users, organizations, organization_members/invitations/settings, projects, project_members, issue_statuses/priorities/labels, issues, issue_labels, issue_dependencies, sprints, sprint_issues, sprint_snapshots, comments, mentions, notifications, activity_logs, ai_requests), normalized to 3NF with one deliberate denormalization (`issues.organization_id`, kept consistent by application logic and checked by a dedicated integrity test) for tenant-scope query performance.

Full schema + ER diagram: [`docs/04-database-schema.md`](docs/04-database-schema.md).

## Screenshots

Not included yet. A realistic demo dataset ("DevFlow Technologies": 6 users across all 5 roles, 2 projects, 19 issues, 3 sprints, comments, and notifications) is ready via `php artisan db:seed --class="Database\Seeders\DemoSeeder"` — see [`docs/SCREENSHOT_GUIDE.md`](docs/SCREENSHOT_GUIDE.md) for exact setup steps, demo account credentials, and a checklist matched to the seeded data for capturing the Dashboard, Kanban board, Issue detail, Sprint view, and AI assistant panel.

## Installation

### Prerequisites
- PHP 8.3+ and Composer **or** nothing at all — this repo ships a portable, zero-admin-install PHP/Composer toolchain under `.tools/` (see [`docs/12-decisions-and-risks.md`](docs/12-decisions-and-risks.md) for why)
- Node.js 20+ and npm

### Backend

```bash
cd backend
cp .env.example .env
touch database/database.sqlite
../.tools/bin/php artisan key:generate
../.tools/bin/composer install
../.tools/bin/php artisan migrate
../.tools/bin/php artisan serve
```

Optionally, seed a realistic demo dataset (org, users across every role, projects, issues, sprints, comments, notifications) for manual QA: `../.tools/bin/php artisan db:seed --class="Database\Seeders\DemoSeeder"` — see [`docs/SCREENSHOT_GUIDE.md`](docs/SCREENSHOT_GUIDE.md) for demo account credentials and a guided walkthrough.

If you have your own PHP/Composer on `PATH`, just use `php`/`composer` directly — nothing depends on the portable toolchain.

### Frontend

```bash
cd frontend
cp .env.example .env   # VITE_API_URL=http://localhost:8000
npm install
npm run dev
```

Open the URL Vite prints (default `http://localhost:5173`).

## Environment configuration

See [`backend/.env.example`](backend/.env.example) and [`frontend/.env.example`](frontend/.env.example) for the full list. The ones that actually matter day-to-day:

| Variable | Where | Purpose |
|---|---|---|
| `APP_DEBUG` | backend | **Must be `false` in production** — the example defaults to `false` on purpose |
| `FRONTEND_URLS` / `SANCTUM_STATEFUL_DOMAINS` | backend | Must list every origin the frontend is actually served from, exactly |
| `AI_PROVIDER`, `AI_PROVIDER_API_KEY` | backend | Leave unset to run with AI disabled (the app works fully without it) |
| `VITE_API_URL` | frontend | The backend's base URL |

## Running with Docker

A `docker-compose.yml` at the repo root wires up Postgres, Redis, the Laravel app (php-fpm + nginx), a queue worker, and the frontend (built and served by nginx). Copy the root `.env.example` to `.env`, make sure `backend/.env` exists with a generated `APP_KEY`, then:

```bash
docker compose up --build
```

**This stack has not been run in a real container runtime in the environment this project was built in** (no Docker was available) — the Dockerfiles and compose config were written and reviewed carefully against known Docker/Laravel/Nginx pitfalls, but treat it as unverified until you run it yourself. See [Known limitations](#known-limitations).

## Testing

```bash
# Backend — 100/100 passing
cd backend && ../.tools/bin/php artisan test

# Frontend — 29/29 passing
cd frontend && npm test

# Frontend type-check + production build
cd frontend && npx tsc -b && npm run build
```

Backend tests include dedicated negative/unauthorized/cross-tenant cases per module (not just happy-path 200 checks) — e.g. asserting a member of Organization A gets a 403/404 when trying to touch Organization B's data via any route, including through a sibling project's nested routes.

## API documentation

Full OpenAPI 3.0 spec, generated from the real registered routes (not written speculatively): [`docs/13-openapi.yaml`](docs/13-openapi.yaml).

## AI integration

The AI layer is a swappable service, not a hardcoded OpenAI call scattered through controllers:

```
AiProvider (interface)  →  OpenAiProvider (implementation)  →  AiAssistantService (the only class the rest of the app talks to)
```

- Switching providers is a config change (`AI_PROVIDER` env var), never a code change
- Every AI feature (generate description, suggest priority, breakdown subtasks) builds its prompt from real DB context passed as **delimited JSON data**, never free-text-concatenated into the instruction string — basic prompt-injection hygiene
- Responses are validated against an expected JSON shape before ever reaching the client; a malformed response becomes a clean `ai_invalid_response` error, never a 500 and never partially-applied data
- A rolling-failure circuit breaker short-circuits to "unavailable" after repeated provider failures, instead of piling up slow failing requests
- **The app is fully functional with no AI provider configured at all** — this is tested explicitly, not just asserted
- AI never writes to core tables directly — every suggestion is returned to the client and only applied through the exact same authorized, validated write path a human-initiated edit would use

Full design doc: [`docs/08-ai-architecture.md`](docs/08-ai-architecture.md).

## Security considerations

Verified, not assumed — see [`docs/12-decisions-and-risks.md`](docs/12-decisions-and-risks.md) for the full audit log. Highlights:

- **Tenant isolation**: defense-in-depth (global scope + independent Policy re-check on every module); every module has a dedicated cross-tenant test suite
- **Authentication**: Sanctum SPA cookie-session auth — no bearer tokens stored in `localStorage` (avoids token exfiltration via XSS)
- **Mass assignment**: every model uses an explicit `#[Fillable(...)]` allow-list
- **SQL injection**: all raw SQL fragments in the codebase are static strings with zero user-input interpolation (verified by direct audit, not just "we use an ORM")
- **XSS**: zero uses of `dangerouslySetInnerHTML` in the frontend; all user/AI-generated content is rendered as plain React children (auto-escaped)
- **Rate limiting**: separate named limiters for general API traffic, auth endpoints (stricter, to slow credential stuffing), and AI endpoints (stricter still, since they're the most expensive calls)
- **Dependency vulnerabilities**: `composer audit` and `npm audit` both run clean as of the last audit pass — 5 Symfony CVEs found and patched during this project's own security review (see decisions log)
- **Secrets**: no `.env` files or API keys are committed; verified by direct repository scan, not just trusting `.gitignore`

No system is "100% secure," and this project does not claim to be — the above are specific, verified properties, not a blanket assurance.

## Deployment

Target hosting (not yet actually deployed — see [Known limitations](#known-limitations)):

| Component | Suggested host | Why |
|---|---|---|
| Laravel backend | Railway, Render, or Fly.io | Free/low-cost tiers, straightforward Docker-based deploys |
| PostgreSQL | Railway/Render managed Postgres, or Supabase | Free tier available, no server to manage |
| Redis | Railway/Render managed Redis, or Upstash | Free tier available |
| React frontend | Vercel, Netlify, or Cloudflare Pages | Free tier, built for static/SPA hosting |

Production environment variables, HTTPS, and CORS are already parameterized (`APP_URL`, `FRONTEND_URLS`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_SECURE_COOKIE`) — no code changes needed to point them at real domains, only `.env` values. The app has not been deployed yet; deploying requires creating accounts on the chosen platforms.

## Known limitations

Stated plainly, not glossed over:

- **Docker/Compose stack is unverified** — written and reviewed, but not yet run with a real Docker daemon
- **Not deployed to a live URL** — hosting has not been set up yet
- **No comment @mention picker UI** — the API supports `mentioned_user_ids`, the frontend form doesn't yet have an autocomplete for it
- **A few destructive actions use the browser's native `confirm()`** instead of a styled dialog
- **No automated test for the Kanban drag-and-drop gesture itself** — `@dnd-kit`'s pointer simulation is unreliable under jsdom; the underlying status-update logic is tested directly instead, and the drag interaction was verified manually
- **No WebSocket/live-update layer** — data refreshes via polling/refetch-on-focus (TanStack Query), not a real-time push

## Future improvements

- Real-time updates via Laravel Reverb/WebSockets instead of polling
- Postgres full-text search for issue search
- A GitHub integration (link a commit/PR to an issue)
- Code-splitting the frontend bundle (currently a single ~1.3MB chunk — functional, but worth lazy-loading routes)
- An actual CI run against this repository's GitHub Actions workflow, and a real deployment, once hosting accounts are available

---

See [`docs/README.md`](docs/README.md) for the complete phase-by-phase documentation (planning, architecture, API spec, testing strategy, and the full decisions-and-risks log referenced throughout this README).

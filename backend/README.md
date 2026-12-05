# DevFlow Backend

Laravel 13 / PHP 8.3 modular-monolith API. See `/docs` at the repository root for the full architecture, database schema, and API specification this implementation follows.

## Running locally (no installers required)

This repo ships a portable PHP + Composer toolchain under `../.tools` (gitignored — see `docs/12-decisions-and-risks.md` for why). From the `backend/` directory:

```bash
# first time only
cp .env.example .env
touch database/database.sqlite
../.tools/bin/php artisan key:generate
# Optional: set APP_DEBUG=true in your new .env for verbose local error pages.
# The committed .env.example defaults it to false on purpose — a safe
# template that won't leak stack traces if ever copied straight to production.

# every time
../.tools/bin/composer install
../.tools/bin/php artisan migrate
../.tools/bin/php artisan serve
```

If you have your own PHP 8.3+/Composer on PATH, just use `php`/`composer` directly instead of the `../.tools/bin/` wrappers — nothing in the app depends on the portable toolchain.

Local dev and the test suite run on SQLite + the `database`/`sync` queue and cache drivers. Production (and any Docker-based environment) targets PostgreSQL + Redis exactly as specified in `docs/03-architecture.md` — switching is a `.env` change only.

### Demo data (for manual QA / screenshots)

```bash
../.tools/bin/php artisan db:seed --class="Database\Seeders\DemoSeeder"
```

Seeds a realistic "DevFlow Technologies" organization (6 users across every role, 2 projects, 19 issues, sprints, comments, notifications) through the same Actions the real API uses — not raw fixtures. Idempotent, and refuses to run in production. See `../docs/SCREENSHOT_GUIDE.md` for demo account credentials and a full walkthrough.

## Tests

```bash
../.tools/bin/php artisan test
```

## Modules implemented

Foundation, Auth, Organizations/Multi-Tenancy, RBAC, Projects, Tasks/Issues (+ reference data, dependencies, activity history), Sprints, Collaboration (comments/mentions/notifications), Analytics, AI Assistant (provider-independent, functions with no provider configured), Background Jobs & Caching. 99/99 tests passing, including cross-tenant/unauthorized negative cases throughout — not just happy-path checks.

## API

Base path: `/api/v1`. Tenant-scoped endpoints (outside `/organizations/{organization}/...`) require an `X-Organization-Id` header identifying the active organization; the server validates the caller's membership before honoring it.

Full endpoint reference: [docs/13-openapi.yaml](../docs/13-openapi.yaml) (OpenAPI 3.0, generated from the actual registered routes).

# Portfolio presentation materials

Supporting copy for presenting DevFlow outside the repo (GitHub, CV, LinkedIn, interviews). Everything below is grounded in what was actually built and tested — see [`README.md`](../README.md) and [`12-decisions-and-risks.md`](12-decisions-and-risks.md) for the evidence behind each claim.

## GitHub repository description (short, for the repo's "About" field)

> Multi-tenant project & issue tracker (Linear/Jira-style) with an AI assistant — Laravel 13 API + React 19/TypeScript SPA, real RBAC, tenant isolation, and a swappable AI provider layer.

## Project summary (for a portfolio page / case study intro)

DevFlow is a full-stack, multi-tenant project and issue tracking platform built to demonstrate production-grade system design decisions rather than CRUD-tutorial patterns: real organization-level data isolation enforced in two independent layers, a five-tier role system checked server-side on every action (not just hidden in the UI), and an AI assistant built behind a provider-agnostic interface so the app keeps working — including its own test suite — with no AI provider configured at all. The backend is a modular monolith in Laravel 13 with 100 passing tests, including dedicated cross-tenant negative tests per module; the frontend is a React 19 + TypeScript SPA with a drag-and-drop Kanban board, sprint burndown charts, and a notification/activity feed, all driven by the real API with zero mocked production data.

## CV / resume feature bullets

- Designed and built a multi-tenant SaaS platform (Laravel 13 + React 19/TypeScript) with defense-in-depth tenant isolation: a global Eloquent scope plus an independent per-request Policy re-check against each resource's own tenant ID, verified by dedicated cross-organization test suites in every module
- Implemented a five-tier RBAC system (Owner/Admin/PM/Developer/Viewer) enforced entirely server-side via Laravel Policies, covering projects, issues, sprints, and comments
- Built a provider-agnostic AI integration layer (interface + service, OpenAI-compatible implementation) with response-shape validation, a failure-rate circuit breaker, and full graceful degradation when no provider is configured — shipped with its own disabled-state test coverage
- Shipped a drag-and-drop Kanban board (@dnd-kit), sprint planning with burndown charts (Recharts), and a real-time-feeling notification/activity feed, all backed by a paginated, filterable REST API
- Found and fixed a real N+1 query and 5 vulnerable transitive dependencies (Symfony CVEs) during a self-directed security and performance audit; added regression tests for both
- Authored Docker multi-stage builds (PHP-FPM + nginx, separate frontend build/runtime stages) and a GitHub Actions CI pipeline running dependency audits, type-checking, linting, and the full test suite on every push

## LinkedIn project description (1 short paragraph)

Built DevFlow, a multi-tenant project/issue-tracking platform (think a scoped-down Linear or Jira) end-to-end: Laravel 13 API with real row-level tenant isolation and server-enforced RBAC, a React 19 + TypeScript frontend with a drag-and-drop Kanban board and sprint analytics, and an AI assistant that drafts task descriptions and suggests subtasks behind a swappable provider layer that degrades gracefully with no API key configured. 100 backend tests, 29 frontend tests, a self-run security and dependency audit (fixed an N+1 query and 5 transitive CVEs), and Docker/CI configs for a clone-and-run setup.

## Demo video script (2–3 minutes)

**0:00–0:15 — Hook / what it is**
"This is DevFlow — a multi-tenant project and issue tracker, like a scoped-down Linear or Jira. I built the full stack: Laravel API, React frontend, and an AI assistant, with a real focus on the parts most portfolio projects skip — proper multi-tenancy and role-based access control enforced on the server, not just hidden in the UI."

**0:15–0:45 — Core workflow**
Log in → show the organization switcher (mention: a user can belong to multiple orgs, each fully isolated). Create/open a project → show the Kanban board, drag an issue between columns, open an issue to show subtasks, labels, dependencies, and the comment thread with an @mention.

**0:45–1:15 — Sprints & analytics**
Open a sprint, show the burndown chart, close the sprint (mention: this takes an immutable snapshot). Jump to the analytics dashboard — point out this is computed live from real issue data, not fixture numbers.

**1:15–1:45 — AI assistant**
Open an issue, trigger "Generate description" or "Break into subtasks," show the suggestion appearing in a review panel, and explicitly accept or discard it. Call out: "Nothing from the AI ever writes to the database directly — it always comes back here for a human decision first."

**1:45–2:15 — RBAC & security, briefly**
Switch to (or mention) a Viewer-role account attempting a restricted action and getting a clean 403. One sentence on tenant isolation: "Every module has a test that logs in as a member of one organization and confirms they're rejected trying to touch another organization's data — not just trusted to not try."

**2:15–2:45 — Engineering practices**
Quick cut to the terminal: `php artisan test` (100 passing) and `npm test` (29 passing). Mention Docker Compose + GitHub Actions CI configs are in the repo for a clone-and-run setup.

**2:45–3:00 — Close**
"Full source, architecture docs, and API spec are in the GitHub repo — link below."

## Interview-ready technical decisions

Be ready to explain the *reasoning*, not just the implementation, for each of these:

1. **Why a modular monolith instead of microservices.** A single deployable with enforced module boundaries (modules only talk through public Services/Actions/Events) gets most of the maintainability benefit of service separation without the operational cost of a distributed system a solo project doesn't need yet — and it can be split later if a module boundary turns out to need its own scaling story.
2. **Why two layers of tenant isolation instead of one.** A global Eloquent scope is efficient but silently bypassable (raw queries, `withoutGlobalScope`, a forgotten trait on a new model). Backing it with a Policy that independently re-derives the organization ID from the resolved model's own attribute means a bug in either layer alone doesn't leak data — and this is actually tested, with a cross-tenant negative test per module, not just asserted.
3. **Why Sanctum cookie sessions instead of JWT/bearer tokens in localStorage.** Removes an entire class of token-exfiltration-via-XSS risk; the tradeoff is CSRF, which is handled by Sanctum's built-in CSRF cookie plus SameSite cookie attributes.
4. **Why the AI layer is an interface, not a direct SDK call in controllers.** Providers change (and get deprecated); an `AiProvider` interface behind a single `AiAssistantService` means swapping providers is a config change, and — more importantly — the whole app's AI features can be unit-tested against a fake provider and are proven to work with *no* provider configured at all, which matters because a flaky or rate-limited AI vendor should never be able to take down the rest of the product.
5. **Why AI suggestions always round-trip through a human accept/discard step.** Two reasons: correctness (LLMs can be wrong) and security (an AI response is treated as untrusted input to a normal, already-authorized write path — it never gets its own privileged write path that could become a prompt-injection target).
6. **What the N+1 fix actually was and how it was caught.** `OrganizationResource` was calling `$user->roleIn($org->id)` per row when serializing a list, each call issuing its own query; the user's organizations are already loaded via a `belongsToMany` with the role on the pivot, so reading `$this->pivot?->role` first (falling back to the query only for single-resource responses where no pivot is loaded) eliminates the per-row query entirely. Caught during a deliberate performance audit pass, not a reported bug, and locked in with a regression test asserting zero extra queries.
7. **What was deliberately left unverified, and why that's stated rather than hidden.** The Docker Compose stack and GitHub Actions CI were authored carefully against known pitfalls (multi-stage build target ordering, nginx needing the bundled `public/` directory, avoiding a duplicate migration race between the app and queue containers) but never run in a real Docker daemon, because none was available in the build environment — the README says this explicitly rather than claiming a deployment that didn't happen.

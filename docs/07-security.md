# 07 — Security Design

| Concern | Design |
|---|---|
| **Password hashing** | bcrypt via Laravel's `Hash` facade (default driver), cost factor 12. Never stored/logged in plaintext; `password` excluded from all API Resources and model `$hidden`. |
| **Authentication** | Sanctum SPA cookie-session auth. Session cookie: `HttpOnly`, `Secure` (prod), `SameSite=Lax`. CSRF protected via Sanctum's stateful-domain XSRF cookie mechanism — the frontend must be served from a domain listed in `SANCTUM_STATEFUL_DOMAINS`. |
| **Authorization / tenant isolation** | Defense in depth per [03-architecture.md](03-architecture.md) §3: global Eloquent scope + per-resource Policy re-check + route-model binding through parent resources + CI isolation tests. No endpoint trusts a client-supplied `organization_id` on the request body to decide scope — it's always derived server-side from the validated tenant context + the resource's own stored `organization_id`. |
| **Input validation** | All input validated via Form Requests with explicit rules (allow-list fields; `$request->validated()` only, never raw `$request->all()` into a model `fill()`). |
| **SQL injection** | Eloquent query builder / parameter binding everywhere; no raw string interpolation into `DB::raw`/`whereRaw`. Filter/sort query params are mapped through an explicit allow-list per endpoint (§ [05-api-specification.md](05-api-specification.md)), never passed through to column names directly. |
| **XSS** | React escapes by default; no `dangerouslySetInnerHTML` except the markdown renderer for comments/descriptions, which uses a sanitizing markdown pipeline (e.g. `rehype-sanitize`) stripping script/event-handler content. API responses set `Content-Type: application/json` (not interpreted as HTML). CSP header set via middleware disallowing inline scripts in production. |
| **CSRF** | Covered by Sanctum's SPA cookie flow (XSRF-TOKEN cookie + header) for the stateful-domain SPA; stateless API tokens (if ever issued for third-party integrations, out of v1 scope) would not need CSRF since they're not cookie-based. |
| **Rate limiting** | `throttle:api` (60/min/user) default; `throttle:ai` (10/min/user) on AI endpoints; `throttle:auth` (5/min/IP) on login/register/password-reset to slow credential-stuffing/enumeration. |
| **File handling** | Out of v1 scope (no attachments module); when added, uploads must: validate MIME by content-sniff not extension, store outside the public webroot / in object storage with randomized keys, serve via a signed-URL/streamed controller that re-checks tenant authorization on every download — never a direct public path. |
| **Secret management** | All credentials (DB, Redis, AI provider keys, app key) via `.env`, loaded through Laravel config, never committed. `.env.example` documents required keys with placeholder values. In CI, secrets come from GitHub Actions encrypted secrets, not committed files. AI provider keys are read only inside the `Ai` module's provider classes — never passed to the frontend. |
| **Audit logging** | `activity_logs` is append-only (no update/delete routes expose it); every status/assignee/priority/sprint/label mutation on an issue is logged with actor + diff, per FR-27. AI calls are logged in `ai_requests` with provider/latency/status for observability (NFR-6), with prompt/response content truncated or redacted of any PII beyond what's needed to debug. |
| **Session fixation / hijacking** | Session regenerated on login (Laravel default); logout invalidates the session server-side, not just client cookie clear. |
| **Mass assignment** | Every model declares `$fillable` explicitly (never `$guarded = []`), so adding a column doesn't silently become client-writable. |
| **Dependency security** | `composer audit` and `npm audit` run in CI (see [09-roadmap.md](09-roadmap.md) Milestone 0); Dependabot (or equivalent) enabled on the repo. |
| **Error disclosure** | `APP_DEBUG=false` in any non-local environment; 500 responses return a generic message + a correlation id, full trace only in server logs. |

## Threat model summary (what this design is explicitly defending against)

1. **Cross-tenant data access** (highest priority for this product) — addressed by the layered isolation strategy above; this is the one category with a dedicated automated test suite, not just code review.
2. **Privilege escalation within an org** (Member acting as Admin) — addressed by Policies checking role on every mutating action, tested per-role in Feature tests.
3. **Credential attacks** (stuffing, brute force) — addressed by rate limiting + bcrypt cost + no username enumeration differences between "wrong password" and "no such user" in login error messages.
4. **Stored XSS via markdown content** (comments/descriptions are the main untrusted-HTML surface) — addressed by sanitized rendering, not just escaping, since markdown-to-HTML pipelines are exactly where unsanitized raw HTML passthrough bugs happen.
5. **AI-provider-originated risk** — a malicious or malformed AI response must not be able to inject unvalidated content directly into the database or render as unsanitized HTML; see [08-ai-architecture.md](08-ai-architecture.md) §"Output validation."

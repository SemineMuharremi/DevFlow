# 05 — API Specification

> **Status (2026-11-25):** This document is the Phase 1 plan. The implemented backend is now fully built (modules A–K); the authoritative, implementation-accurate API reference is [13-openapi.yaml](13-openapi.yaml), generated from the actual routes. Differences from this plan are intentional and are logged in [12-decisions-and-risks.md](12-decisions-and-risks.md) — notably: the RBAC role set (5 roles, not 4), and AI endpoints are rate-limited with `throttle:ai` as planned but implemented synchronously rather than via queued jobs for the summary/risk features (documented tradeoff, see §12).

## 1. Conventions

- **Versioning**: URI-based, `/api/v1/...`. A new major version is only introduced for breaking changes; additive fields never bump version.
- **Auth**: Laravel Sanctum, SPA cookie-session mode (`withCredentials`, `XSRF-TOKEN` cookie + `X-XSRF-TOKEN` header handled by axios/fetch automatically). No bearer tokens for the first-party SPA — avoids storing tokens in localStorage (XSS exfiltration risk).
- **Tenant context**: every tenant-scoped request must include header `X-Organization-Id: <id>`. Missing/invalid/non-member → `409 Conflict` with code `organization_context_required` (distinct from 401/403 so the frontend can prompt an org switch rather than a login).
- **Content type**: `application/json` both ways. File uploads (future attachments) use `multipart/form-data` on dedicated endpoints.
- **Pagination**: cursor-agnostic page-based for v1 (`?page=2&per_page=25`, max `per_page=100`). Response envelope:
```json
{
  "data": [ ... ],
  "meta": { "current_page": 2, "per_page": 25, "total": 134, "last_page": 6 },
  "links": { "next": "...", "prev": "..." }
}
```
- **Filtering/sorting**: `?filter[status]=in_progress&filter[assignee_id]=12&sort=-priority,due_date` (leading `-` = descending). Each endpoint documents its allowed filter/sort keys explicitly (allow-list, never arbitrary column passthrough — SQL injection / information-disclosure guard).
- **Errors**: RFC 7807-flavored:
```json
{
  "message": "The given data was invalid.",
  "errors": { "title": ["The title field is required."] },
  "code": "validation_error"
}
```
Standard HTTP codes: 400 malformed, 401 unauthenticated, 403 unauthorized, 404 not found (also returned instead of 403 when resource existence itself would leak cross-tenant info), 409 conflict (tenant context, state conflicts e.g. closing an already-closed sprint), 422 validation, 429 rate-limited, 500 unexpected (logged, generic message to client).
- **Rate limiting**: `throttle:api` default 60 req/min/user. AI endpoints: separate stricter limiter (`throttle:ai`, e.g. 10 req/min/user) since they're the most expensive calls.
- **Idempotency**: mutating AI-trigger endpoints accept an optional `Idempotency-Key` header to avoid duplicate provider calls on client retry.

## 2. Endpoint inventory by module

### Auth
| Method | Path | Notes |
|---|---|---|
| POST | /api/v1/register | |
| POST | /api/v1/login | |
| POST | /api/v1/logout | |
| POST | /api/v1/email/verify/{id}/{hash} | signed |
| POST | /api/v1/password/forgot | |
| POST | /api/v1/password/reset | |
| GET | /api/v1/me | current user + organization memberships |

### Organizations
| Method | Path | Notes |
|---|---|---|
| GET | /api/v1/organizations | orgs the user belongs to |
| POST | /api/v1/organizations | create, caller becomes Owner |
| GET | /api/v1/organizations/{organization} | |
| PATCH | /api/v1/organizations/{organization} | Owner/Admin |
| GET | /api/v1/organizations/{organization}/members | |
| PATCH | /api/v1/organizations/{organization}/members/{member} | change role |
| DELETE | /api/v1/organizations/{organization}/members/{member} | remove |
| GET | /api/v1/organizations/{organization}/invitations | |
| POST | /api/v1/organizations/{organization}/invitations | invite by email |
| DELETE | /api/v1/organizations/{organization}/invitations/{invitation} | revoke |
| POST | /api/v1/invitations/{token}/accept | public (token-authenticated) |
| GET/PATCH | /api/v1/organizations/{organization}/settings | |

### Projects
| Method | Path | Notes |
|---|---|---|
| GET | /api/v1/projects | tenant-scoped, filtered by membership if restricted |
| POST | /api/v1/projects | Admin/Owner |
| GET | /api/v1/projects/{project} | |
| PATCH | /api/v1/projects/{project} | |
| DELETE | /api/v1/projects/{project} | soft delete |
| GET | /api/v1/projects/{project}/members | |
| POST | /api/v1/projects/{project}/members | |
| DELETE | /api/v1/projects/{project}/members/{member} | |

### Issue statuses / priorities / labels (org-level reference data)
| Method | Path | Notes |
|---|---|---|
| GET/POST | /api/v1/organizations/{organization}/statuses | |
| PATCH/DELETE | /api/v1/organizations/{organization}/statuses/{status} | |
| GET/POST | /api/v1/organizations/{organization}/priorities | |
| PATCH/DELETE | /api/v1/organizations/{organization}/priorities/{priority} | |
| GET/POST | /api/v1/organizations/{organization}/labels | |
| PATCH/DELETE | /api/v1/organizations/{organization}/labels/{label} | |

### Issues
| Method | Path | Notes |
|---|---|---|
| GET | /api/v1/projects/{project}/issues | filter/sort per §1 |
| POST | /api/v1/projects/{project}/issues | |
| GET | /api/v1/projects/{project}/issues/{issue} | route-bound through project (see §3 [03-architecture.md](03-architecture.md)) |
| PATCH | /api/v1/projects/{project}/issues/{issue} | |
| DELETE | /api/v1/projects/{project}/issues/{issue} | soft delete |
| POST | /api/v1/projects/{project}/issues/{issue}/dependencies | |
| DELETE | /api/v1/projects/{project}/issues/{issue}/dependencies/{dependency} | |
| GET | /api/v1/projects/{project}/issues/{issue}/activity | |

### Sprints
| Method | Path | Notes |
|---|---|---|
| GET/POST | /api/v1/projects/{project}/sprints | |
| GET/PATCH | /api/v1/projects/{project}/sprints/{sprint} | |
| POST | /api/v1/projects/{project}/sprints/{sprint}/start | |
| POST | /api/v1/projects/{project}/sprints/{sprint}/close | writes snapshot |
| POST | /api/v1/projects/{project}/sprints/{sprint}/issues | add issue(s) |
| DELETE | /api/v1/projects/{project}/sprints/{sprint}/issues/{issue} | remove (sets `removed_at`) |
| GET | /api/v1/projects/{project}/sprints/{sprint}/burndown | derived from `sprint_issues` history / snapshot |

### Comments
| Method | Path | Notes |
|---|---|---|
| GET | /api/v1/issues/{issue}/comments | |
| POST | /api/v1/issues/{issue}/comments | |
| PATCH | /api/v1/comments/{comment} | author only |
| DELETE | /api/v1/comments/{comment} | author or project Admin |

### Notifications
| Method | Path | Notes |
|---|---|---|
| GET | /api/v1/notifications | current user, paginated |
| POST | /api/v1/notifications/{notification}/read | |
| POST | /api/v1/notifications/read-all | |

### Dashboard & Analytics
| Method | Path | Notes |
|---|---|---|
| GET | /api/v1/projects/{project}/analytics/overview | status breakdown, workload |
| GET | /api/v1/projects/{project}/analytics/velocity | historical sprint velocity |
| GET | /api/v1/organizations/{organization}/analytics/overview | cross-project org dashboard |

### AI Assistant
| Method | Path | Notes |
|---|---|---|
| POST | /api/v1/ai/issues/{issue}/generate-description | returns suggestion, not persisted |
| POST | /api/v1/ai/issues/{issue}/breakdown-subtasks | returns suggested subtask list |
| POST | /api/v1/ai/issues/{issue}/suggest-priority | |
| POST | /api/v1/ai/projects/{project}/summary | progress summary |
| POST | /api/v1/ai/projects/{project}/risks | at-risk/delay flags |
| GET | /api/v1/ai/requests | admin/debug view of `ai_requests` log (Owner/Admin only) |

All AI POST endpoints are async-capable: they may return `202 Accepted` with a `request_id` for polling (`GET /api/v1/ai/requests/{id}`) when the provider call is dispatched to a queue rather than awaited inline — decided per-feature based on expected latency (see [08-ai-architecture.md](08-ai-architecture.md)).

## 3. Request/response shape example

`PATCH /api/v1/projects/{project}/issues/{issue}` request:
```json
{ "status_id": 4, "assignee_id": 12 }
```
response `200`:
```json
{
  "data": {
    "id": 231, "code": "ENG-123", "title": "Fix session timeout",
    "status": { "id": 4, "name": "In Progress", "category": "in_progress" },
    "priority": { "id": 2, "name": "High" },
    "assignee": { "id": 12, "name": "Jane Doe" },
    "updated_at": "2026-11-22T10:15:00Z"
  }
}
```

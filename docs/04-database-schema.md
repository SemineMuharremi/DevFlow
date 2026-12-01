# 04 — Database Schema (PostgreSQL)

Conventions: `id` = `bigserial` PK everywhere. All tables have `created_at`, `updated_at` (`timestamptz`); soft-deletable business tables also have `deleted_at`. All tenant-scoped tables have `organization_id bigint not null references organizations(id) on delete cascade`, indexed. Foreign keys default to `RESTRICT` unless noted; children of an aggregate root use `CASCADE`.

## 1. Tables

### users (global, not tenant-scoped)
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| name | varchar(255) | |
| email | varchar(255) | **unique** |
| email_verified_at | timestamptz null | |
| password | varchar(255) | bcrypt hash |
| avatar_url | varchar(2048) null | |
| created_at, updated_at | timestamptz | |

### organizations
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| name | varchar(255) | |
| slug | varchar(255) | **unique**, used in URLs |
| owner_id | bigint FK → users.id | `RESTRICT` — ownership transfer is an explicit action, not a delete side-effect |
| created_at, updated_at | timestamptz | |

### organization_members
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK → organizations.id `CASCADE` | |
| user_id | bigint FK → users.id `CASCADE` | |
| role | varchar(20) | enum check: owner, admin, member, viewer |
| created_at, updated_at | timestamptz | |

**Unique constraint**: `(organization_id, user_id)`. **Index**: `user_id` (to list "my organizations" fast).

### organization_invitations
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| email | varchar(255) | |
| role | varchar(20) | role to grant on accept |
| token | varchar(100) | **unique**, signed/hashed |
| invited_by | bigint FK → users.id `SET NULL` | |
| expires_at | timestamptz | |
| accepted_at | timestamptz null | |
| created_at, updated_at | timestamptz | |

**Index**: `(organization_id, email)`.

### organization_settings
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | **unique** (1:1) |
| settings | jsonb | notification defaults, etc. |
| created_at, updated_at | timestamptz | |

### projects
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| name | varchar(255) | |
| key | varchar(10) | e.g. `ENG`, used in issue codes |
| description | text null | |
| is_restricted | boolean default false | project-level visibility gate |
| created_by | bigint FK → users.id `SET NULL` | |
| created_at, updated_at, deleted_at | timestamptz | |

**Unique constraint**: `(organization_id, key)`.

### project_members
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| project_id | bigint FK → projects.id `CASCADE` | |
| user_id | bigint FK → users.id `CASCADE` | |
| created_at, updated_at | timestamptz | |

**Unique constraint**: `(project_id, user_id)`.

### issue_statuses
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| name | varchar(50) | e.g. "In Progress" |
| category | varchar(20) | enum check: backlog, todo, in_progress, done, cancelled — drives analytics regardless of custom name |
| position | smallint | ordering |
| created_at, updated_at | timestamptz | |

**Unique constraint**: `(organization_id, name)`.

### issue_priorities
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| name | varchar(50) | e.g. "Urgent" |
| level | smallint | numeric rank for sorting |
| created_at, updated_at | timestamptz | |

**Unique constraint**: `(organization_id, name)`.

### labels
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| name | varchar(50) | |
| color | varchar(7) | hex |
| created_at, updated_at | timestamptz | |

**Unique constraint**: `(organization_id, name)`.

### issues
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | denormalized from project for scope performance + defense-in-depth (see §3) |
| project_id | bigint FK → projects.id `CASCADE` | |
| parent_issue_id | bigint FK → issues.id `SET NULL` null | subtask relationship |
| number | integer | per-project sequence, combined with `projects.key` → `ENG-123` |
| title | varchar(255) | |
| description | text null | markdown |
| type | varchar(20) | enum check: task, bug, story, epic |
| status_id | bigint FK → issue_statuses.id `RESTRICT` | |
| priority_id | bigint FK → issue_priorities.id `RESTRICT` null | |
| assignee_id | bigint FK → users.id `SET NULL` null | |
| reporter_id | bigint FK → users.id `SET NULL` | |
| due_date | date null | |
| estimate_points | smallint null | |
| created_at, updated_at, deleted_at | timestamptz | |

**Unique constraint**: `(project_id, number)`. **Indexes**: `organization_id`, `(project_id, status_id)`, `assignee_id`, `parent_issue_id`.

### issue_labels (pivot)
| Column | Type | Notes |
|---|---|---|
| issue_id | bigint FK `CASCADE` | |
| label_id | bigint FK → labels.id `CASCADE` | |

**Composite PK**: `(issue_id, label_id)`.

### issue_dependencies
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| issue_id | bigint FK → issues.id `CASCADE` | the dependent issue |
| depends_on_issue_id | bigint FK → issues.id `CASCADE` | the blocker |
| type | varchar(20) | enum check: blocks, relates_to |
| created_at | timestamptz | |

**Unique constraint**: `(issue_id, depends_on_issue_id, type)`. **Check constraint**: `issue_id <> depends_on_issue_id`.

### sprints
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| project_id | bigint FK → projects.id `CASCADE` | |
| name | varchar(255) | |
| goal | text null | |
| status | varchar(20) | enum check: planned, active, completed |
| starts_on | date | |
| ends_on | date | |
| created_at, updated_at | timestamptz | |

**Index**: `(project_id, status)`.

### sprint_issues (pivot, with history)
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| sprint_id | bigint FK → sprints.id `CASCADE` | |
| issue_id | bigint FK → issues.id `CASCADE` | |
| added_at | timestamptz | |
| removed_at | timestamptz null | kept, not deleted, for burndown accuracy |

**Index**: `(sprint_id, issue_id)` (not unique — an issue can be added/removed/re-added; `removed_at IS NULL` defines "currently in sprint"). Partial unique index: `(sprint_id, issue_id) WHERE removed_at IS NULL`.

### sprint_snapshots
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| sprint_id | bigint FK → sprints.id `CASCADE` | **unique** (one snapshot per sprint, written on close) |
| snapshot | jsonb | issue ids + status + points at close time — immutable |
| created_at | timestamptz | |

### comments
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| commentable_type | varchar(255) | polymorphic (v1: always `issue`, future-proofed) |
| commentable_id | bigint | |
| parent_comment_id | bigint FK → comments.id `CASCADE` null | one level of replies enforced in app layer |
| author_id | bigint FK → users.id `SET NULL` | |
| body | text | markdown |
| created_at, updated_at, deleted_at | timestamptz | |

**Index**: `(commentable_type, commentable_id)`.

### mentions
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| comment_id | bigint FK → comments.id `CASCADE` | |
| mentioned_user_id | bigint FK → users.id `CASCADE` | |
| created_at | timestamptz | |

**Unique constraint**: `(comment_id, mentioned_user_id)`.

### notifications
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| user_id | bigint FK → users.id `CASCADE` | recipient |
| type | varchar(50) | e.g. `issue.assigned`, `comment.mentioned` |
| data | jsonb | payload for rendering |
| read_at | timestamptz null | |
| created_at | timestamptz | |

**Index**: `(user_id, read_at)`.

### activity_logs (append-only)
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| subject_type | varchar(255) | polymorphic, e.g. `issue`, `sprint` |
| subject_id | bigint | |
| actor_id | bigint FK → users.id `SET NULL` null | |
| action | varchar(50) | e.g. `status_changed` |
| changes | jsonb | `{"before": ..., "after": ...}` |
| created_at | timestamptz | no `updated_at` — immutable |

**Index**: `(subject_type, subject_id)`, `organization_id`.

### ai_requests
| Column | Type | Notes |
|---|---|---|
| id | bigserial PK | |
| organization_id | bigint FK `CASCADE` | |
| user_id | bigint FK → users.id `SET NULL` | |
| feature | varchar(50) | e.g. `subtask_breakdown`, `risk_summary` |
| provider | varchar(50) | e.g. `openai`, `anthropic` |
| input_context | jsonb | what was sent (sanitized) |
| output | jsonb null | validated structured output |
| status | varchar(20) | enum check: pending, succeeded, failed, invalid_response |
| error | text null | |
| latency_ms | integer null | |
| created_at | timestamptz | |

**Index**: `(organization_id, feature, created_at)` for observability queries.

## 2. Mermaid ER diagram

```mermaid
erDiagram
    USERS ||--o{ ORGANIZATION_MEMBERS : "has"
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : "has"
    ORGANIZATIONS ||--o{ ORGANIZATION_INVITATIONS : "has"
    ORGANIZATIONS ||--|| ORGANIZATION_SETTINGS : "has"
    ORGANIZATIONS ||--o{ PROJECTS : "owns"
    ORGANIZATIONS ||--o{ ISSUE_STATUSES : "defines"
    ORGANIZATIONS ||--o{ ISSUE_PRIORITIES : "defines"
    ORGANIZATIONS ||--o{ LABELS : "defines"

    PROJECTS ||--o{ PROJECT_MEMBERS : "has"
    USERS ||--o{ PROJECT_MEMBERS : "member of"
    PROJECTS ||--o{ ISSUES : "contains"
    PROJECTS ||--o{ SPRINTS : "has"

    ISSUES ||--o{ ISSUES : "parent/subtask"
    ISSUES ||--o{ ISSUE_DEPENDENCIES : "depends on"
    ISSUES }o--|| ISSUE_STATUSES : "has"
    ISSUES }o--o| ISSUE_PRIORITIES : "has"
    ISSUES }o--o{ LABELS : "tagged via ISSUE_LABELS"
    USERS ||--o{ ISSUES : "assigned to"

    SPRINTS ||--o{ SPRINT_ISSUES : "contains"
    ISSUES ||--o{ SPRINT_ISSUES : "in"
    SPRINTS ||--o| SPRINT_SNAPSHOTS : "closes to"

    ISSUES ||--o{ COMMENTS : "has"
    COMMENTS ||--o{ COMMENTS : "replies"
    COMMENTS ||--o{ MENTIONS : "mentions"
    USERS ||--o{ MENTIONS : "mentioned in"
    USERS ||--o{ COMMENTS : "authors"

    USERS ||--o{ NOTIFICATIONS : "receives"
    ORGANIZATIONS ||--o{ ACTIVITY_LOGS : "logs"
    ORGANIZATIONS ||--o{ AI_REQUESTS : "logs"
    USERS ||--o{ AI_REQUESTS : "requests"
```

## 3. Normalization & integrity notes

- 3NF throughout: reference data (statuses, priorities, labels) is normalized into its own per-org tables rather than stored as free-text strings on `issues`, so renaming a status doesn't require a data migration across every issue row.
- `issues.organization_id` is a deliberate denormalization from `issues.project_id → projects.organization_id`. Rationale: every tenant-scope query and policy check needs `organization_id` on the hot path; without it, every single issue query requires a join to `projects` just to apply the tenant filter. A DB trigger (or an Eloquent `creating` observer, enforced in both places) keeps it consistent; a CI integrity check (§ [10-testing-strategy.md](10-testing-strategy.md)) asserts `issues.organization_id = projects.organization_id` for all rows.
- `sprint_issues` is not a plain pivot — it preserves history (`added_at`/`removed_at`) because sprint burndown accuracy depends on knowing an issue's sprint membership at a point in time, not just "currently in."
- All polymorphic relations (`comments`, `activity_logs`) are currently used for a single concrete type each in v1, but kept polymorphic because "comment on a sprint" / "activity on a project" are natural, low-cost extensions that would otherwise force a breaking schema change.

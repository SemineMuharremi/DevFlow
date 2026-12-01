# 01 — Product Requirements Document (PRD)

## 1. Vision

DevFlow is a multi-tenant SaaS platform for software teams to plan, track, and ship work — issues, projects, sprints — with an AI assistant that reduces the overhead of planning and reporting. It targets the same problem space as Linear/Jira/ClickUp, scoped down to a coherent, fully-working core rather than feature parity.

**Why this project, as a portfolio piece:** it forces real decisions in multi-tenant data isolation, RBAC, relational modeling, async processing, and a provider-agnostic AI integration — the things that separate a CRUD tutorial from a system a hiring engineer would trust in production.

## 2. Target users / personas

| Persona | Goal |
|---|---|
| Organization Owner/Admin | Set up the org, manage billing-free settings, invite members, configure roles |
| Project/Team Lead | Create projects, plan sprints, triage issues, monitor progress |
| Contributor (Developer) | View assigned work, update status, comment, log progress |
| Viewer (stakeholder) | Read-only visibility into project/sprint progress and analytics |

## 3. Scope (Phase 1 product scope — what ships in v1)

**In scope:**
- Multi-organization accounts; a user can belong to many organizations with per-org roles
- Projects, issues/tasks, subtasks, dependencies, labels, priorities, statuses, due dates
- Sprint planning (create sprint, assign issues, start/close sprint, burndown-ready data)
- Comments + activity log per issue
- Notifications (in-app; email as a secondary channel) for assignment, mentions, status changes, due dates
- Role-based access control at the organization and project level
- Dashboard/analytics computed from real DB records (no fixture data in production paths)
- AI assistant: task description drafting, subtask breakdown, progress summaries, risk/delay flags, priority suggestions
- Organization-level data isolation enforced server-side

**Out of scope for v1** (explicitly deferred, revisit after core is solid):
- Billing/payments
- Real-time collaborative editing (operational transform / CRDT text editors)
- Native mobile apps
- Third-party integrations (GitHub/Slack sync) beyond stubs
- Custom workflow builders / configurable status pipelines beyond a fixed sane default
- Full-text search engine (Elasticsearch/Meilisearch) — start with Postgres `tsvector`, revisit if needed

Real-time updates (WebSockets/pusher-style) are a **stretch goal**, not a v1 requirement — polling via TanStack Query refetch intervals is acceptable for v1 and keeps infra scope bounded.

## 4. Core modules

See [03-architecture.md](03-architecture.md) for module responsibilities/boundaries. Summary list:

1. Authentication & User Management
2. Organizations & Multi-Tenancy
3. Team Management & Invitations
4. Role-Based Access Control
5. Projects
6. Tasks & Issues
7. Task Priorities & Statuses
8. Subtasks & Dependencies
9. Sprint Management
10. Comments & Collaboration
11. Notifications
12. Activity Logs
13. Dashboard & Analytics
14. AI Assistant
15. Application Settings

## 5. Success criteria for Phase 1 (this planning phase)

- Every module above has a defined boundary, data model, and API surface before any controller is written.
- The database schema passes a normalization + multi-tenant isolation review (no column lets one org read another org's row without an explicit, auditable join through a shared resource).
- API spec is complete enough that frontend and backend work could proceed in parallel against a contract.
- Security design explicitly states how authorization is enforced at the data layer, not just the UI.

## 6. Non-goals of this document

This PRD does not include UI mockups/wireframes or a marketing narrative. It is an engineering requirements document.

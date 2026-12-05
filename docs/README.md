# DevFlow — Documentation Index

DevFlow is a multi-tenant, AI-assisted project and issue management platform (Linear/Jira/ClickUp-class) built as a production-quality portfolio project.

This `/docs` directory is the single source of truth across all four build phases: planning, backend, frontend, and the final QA/security/deployment-prep pass. The top-level [`README.md`](../README.md) is the project's main entry point; this index is for the detailed design and process docs behind it.

1. [01-prd.md](01-prd.md) — Product Requirements Document: vision, personas, modules, scope
2. [02-requirements.md](02-requirements.md) — Functional & non-functional requirements
3. [03-architecture.md](03-architecture.md) — System architecture, modular monolith design, multi-tenancy strategy
4. [04-database-schema.md](04-database-schema.md) — PostgreSQL schema + Mermaid ER diagram
5. [05-api-specification.md](05-api-specification.md) — REST API conventions + endpoint inventory
6. [06-folder-structure.md](06-folder-structure.md) — Backend and frontend folder layout
7. [07-security.md](07-security.md) — Security design
8. [08-ai-architecture.md](08-ai-architecture.md) — AI service layer design
9. [09-roadmap.md](09-roadmap.md) — Milestones and sequencing
10. [10-testing-strategy.md](10-testing-strategy.md) — Testing approach per layer
11. [11-definition-of-done.md](11-definition-of-done.md) — DoD per module
12. [12-decisions-and-risks.md](12-decisions-and-risks.md) — Architectural review, audit log, and open risks (kept up to date through all phases)
13. [13-openapi.yaml](13-openapi.yaml) — OpenAPI 3.0 spec generated from the real registered routes
14. [14-portfolio-presentation.md](14-portfolio-presentation.md) — Repo description, CV/LinkedIn copy, demo script, interview talking points
15. [15-final-report.md](15-final-report.md) — Phase 4 final report: verified results, security fixes, deployment status, limitations
16. [SCREENSHOT_GUIDE.md](SCREENSHOT_GUIDE.md) — Demo data seeder usage, demo account credentials, and a screenshot-capture checklist

## Status

Planning, backend (Laravel 13), frontend (React 19/TypeScript), and a final audit/hardening/deployment-prep pass are all complete. Backend: 100/100 tests passing. Frontend: 29/29 tests passing. Docker Compose and GitHub Actions CI configs are written but not yet run in a real container runtime — see the root [README.md](../README.md#known-limitations) for exactly what is and isn't verified.

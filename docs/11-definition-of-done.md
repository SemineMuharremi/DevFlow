# 11 — Definition of Done, per Module

A module is **Done** only when all of the following hold. This is the same checklist for every module; module-specific additions are noted where relevant.

## Universal checklist

- [ ] Migrations written, reviewed against [04-database-schema.md](04-database-schema.md) (constraints, indexes, FKs match).
- [ ] Models declare explicit `$fillable`, relationships, and (if tenant-scoped) use `BelongsToOrganization`.
- [ ] Form Requests validate every input field explicitly; no `$request->all()` passed to mass-assignment.
- [ ] Policy class exists covering every mutating + every sensitive read action, tested for all four roles.
- [ ] Controllers are thin (delegate to one Action/Service call); no business logic inline.
- [ ] API Resources used for every response; no raw model `toArray()` leakage of internal/foreign-org fields.
- [ ] Endpoints match [05-api-specification.md](05-api-specification.md) exactly (path, verb, response envelope, error codes) or the spec doc is updated in the same PR if a deviation was necessary (spec is kept truthful, not aspirational).
- [ ] Feature tests cover: happy path, validation failure, unauthorized (wrong role), cross-tenant isolation (wrong org).
- [ ] Domain events dispatched where other modules need to react (notifications, activity log), and at least one listener-side test confirms the reaction fires.
- [ ] Frontend: feature folder with typed `api.ts`, TanStack Query hooks, at least the primary list/detail/create/edit flows built and manually exercised in the browser.
- [ ] Frontend: loading, empty, and error states handled (not just the happy path) for every data-fetching view.
- [ ] No secrets, no hardcoded tenant IDs, no commented-out dead code left in the diff.
- [ ] CI green (lint, typecheck, full test matrix per [10-testing-strategy.md](10-testing-strategy.md)).
- [ ] This module's row in [09-roadmap.md](09-roadmap.md) exit criteria is independently re-verified, not just "tests pass."

## Module-specific additions

- **Organizations/RBAC**: last-Owner-cannot-be-removed invariant tested; invitation token expiry tested.
- **Issues**: dependency cycle prevention tested (`A depends on B depends on A` rejected); soft-delete doesn't orphan subtasks.
- **Sprints**: snapshot immutability tested (no endpoint can mutate a `sprint_snapshots` row after creation); burndown math verified against a hand-computed fixture.
- **Collaboration**: markdown sanitization verified with an actual XSS payload fixture (`<script>`, `onerror=`) asserted stripped.
- **Notifications**: at-most-one email sent per event even under retry (idempotency of the notification job).
- **Activity Log**: append-only enforced at the route level (no PATCH/DELETE routes registered) and ideally at the DB level (no `UPDATE`/`DELETE` grant on the table for the app's DB role, if practical in the chosen hosting setup).
- **AI Assistant**: all four failure modes in [08-ai-architecture.md](08-ai-architecture.md) §5 covered by tests with a fake provider; manually verified the app boots and functions with no AI key configured.
- **Analytics**: at least one dashboard number cross-checked by hand against seeded data in a test, not just "renders without error."

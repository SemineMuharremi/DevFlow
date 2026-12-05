# Screenshot capture guide

Step-by-step instructions for capturing real screenshots of DevFlow using the seeded "DevFlow Technologies" demo dataset. Follow this exactly — every reference below (project keys, issue titles, sprint names) matches what the seeder actually created, verified by querying the database directly.

## 1. Set up the demo environment

```bash
cd backend
php artisan migrate        # if you haven't already
php artisan db:seed --class="Database\Seeders\DemoSeeder"
php artisan serve          # backend on http://localhost:8000
```

In a second terminal:

```bash
cd frontend
npm run dev                # frontend on http://localhost:5173 (or 5174)
```

The seeder is **idempotent and dev-only** — it refuses to run if `APP_ENV=production`, and if you run it twice it just prints "Demo data already present" and does nothing. To reset the demo environment from scratch:

```bash
cd backend
php artisan migrate:fresh
php artisan db:seed --class="Database\Seeders\DemoSeeder"
```

(`migrate:fresh` drops all tables — only ever run this against your local dev database, never production.)

## 2. Demo accounts

All demo accounts use the password `DemoPass123!`. These are local-only, non-production, clearly fake credentials — nothing here should ever be used outside your own machine.

| Email | Name | Role |
|---|---|---|
| `owner@devflow.test` | Elena Vasquez | Owner |
| `admin@devflow.test` | Marcus Chen | Admin |
| `pm@devflow.test` | Priya Sharma | Project Manager |
| `dev@devflow.test` | Jordan Reyes | Developer |
| `dev2@devflow.test` | Sam Okafor | Developer |
| `viewer@devflow.test` | Taylor Kim | Viewer |

Organization: **DevFlow Technologies**. Projects: **Platform Core** (key `PLAT`) and **Mobile App** (key `MOB`).

## 3. Browser setup

- Use a desktop viewport of **1440 × 1000** for every non-mobile screenshot (your browser's responsive design mode, or just resize the window).
- Close any browser dev tools panel before capturing.
- Wait for loading skeletons/spinners to finish before capturing — every screen below should be fully loaded with real data, not a loading state.
- Log in as the account noted for each screenshot (switching accounts: log out via the user menu, then log back in as the next one).

## 4. Screenshot checklist

Save every file to `docs/screenshots/` with the exact filename given.

### 1. `dashboard.png` — Main Dashboard
Log in as **owner@devflow.test**. Land on the dashboard after login (or navigate to `/`). You should see project summaries for Platform Core and Mobile App, recent activity (issue-created entries), and upcoming items. Capture once everything has loaded.

### 2. `project-overview.png` — Project Overview
From the dashboard, open **Platform Core**. This should show the project header (key `PLAT`), its member list (all 6 demo users), and the tabs for board/issues/sprints/settings. Capture the overview/issues tab.

### 3. `kanban-board.png` — Kanban Board
Within Platform Core, open the **Board** tab. You should see columns for Backlog / To Do / In Progress / Done / Cancelled with cards distributed across them — e.g. "Fix memory leak in worker queue" (`PLAT-3`) and "Add Redis caching layer" (`PLAT-11`) in **In Progress**, "API rate limiting" (`PLAT-5`) and "Write API documentation" (`PLAT-9`) in **To Do**, "Design authentication flow" (`PLAT-1`) and "Set up CI/CD pipeline" (`PLAT-4`) in **Done**. Capture the full board.

### 4. `task-details.png` — Task Details
Click into **`PLAT-3` "Fix memory leak in worker queue"**. This issue has: an Urgent priority, a Bug label, assignee Sam Okafor, and two comments — one from Elena Vasquez mentioning @Sam Okafor, one reply from Sam. Capture with the comment thread visible.

### 5. `sprint-management.png` — Sprint Management
From Platform Core, open the **Sprints** tab, then open **"Sprint 2 - Hardening"** (the active sprint — the other, "Sprint 1 - Foundation", is already completed). It should show its 4 issues (`PLAT-2`, `PLAT-3`, `PLAT-5`, `PLAT-11`) and a burndown chart. Capture the sprint detail view.

### 6. `team-management.png` — Team Management
Open **Organization Settings → Members** (as Elena/Owner, or Marcus/Admin). You should see all 6 members with their roles (Owner/Admin/Project Manager/Developer ×2/Viewer). Capture the member list.

### 7. `analytics.png` — Analytics Dashboard
Open the **Analytics** view for Platform Core (or the organization-wide analytics, whichever your build exposes). It should show real status-breakdown and priority-breakdown charts reflecting the 11 Platform Core issues — not placeholder/zero data. Capture once charts have rendered.

### 8. `ai-assistant.png` — AI Assistant
Open any issue (e.g. `PLAT-6` "Database connection pooling", which has no description yet) and open the AI Assistant panel. Trigger "Generate description" or "Suggest subtasks."
- **If you have an `AI_PROVIDER_API_KEY` configured**: capture the real suggestion in the accept/discard review panel.
- **If you don't** (the default local setup): capture the panel showing its clean "AI assistant unavailable" state instead — that is itself a real, correct, and worth-documenting behavior (the app never fakes an AI response), not a broken screen. Either is an acceptable, honest capture.

### 9. `organization-settings.png` — Organization Settings
Open **Organization Settings → General** (as Elena/Owner). Capture the organization name/slug settings view.

### Optional: mobile viewport
Resize to a phone-sized viewport (e.g. 390 × 844) and capture the Dashboard and Kanban board again as `dashboard-mobile.png` / `kanban-board-mobile.png`, if you want to document responsive behavior.

## 5. What to avoid capturing

- Any loading spinner or skeleton state
- Browser dev tools panels
- Real email addresses, tokens, or API keys visible anywhere on screen (the demo accounts above are fine — they're fake and documented)
- Error states, unless you're deliberately documenting the AI-unavailable state (step 8) or a known limitation

## 6. After capturing

Send me the image files (or tell me where you saved them) and I'll:
1. Place them in `docs/screenshots/`
2. Add an "Application Screenshots" section to the main `README.md` with proper Markdown image embeds
3. Review them for visual issues (alignment, overflow, broken layouts) and write up anything found in `docs/QA_VISUAL_REPORT.md`, fixing anything that's a real bug

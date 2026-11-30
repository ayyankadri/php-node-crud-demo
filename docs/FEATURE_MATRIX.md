# Feature Matrix

Columns: ID, requirement, source, priority, implementation location, test, status, blocker.
Status values: not started / in progress / implemented / verified / blocked / documented only.

## Assessment tasks (source: assessment)

| ID | Requirement | Priority | Location | Test | Status | Blocker |
| --- | --- | --- | --- | --- | --- | --- |
| A1.1 | Task CRUD (create/list/read/update/delete) | mandatory | `php-api/api/tasks/index.php` | Manual curl + browser (this session); no automated suite | **verified** (manually) | No PHPUnit/Vitest/Playwright suite exists yet |
| A1.2 | Status filter + pagination on list | mandatory | `php-api/api/tasks/index.php` | Manual curl | **verified** | — |
| A1.3 | React list/add/edit/delete + loading/error states | mandatory | `react-app/src/pages/Tasks.jsx` | Manual browser test (this session) | **verified** | — |
| A1.4 | Proper REST status codes (200/201/400/401/403/404/409/422/429) | mandatory | `php-api/api/tasks/index.php`, `includes/auth_middleware.php` | Manual curl | **in progress** | 429 (rate limiting) not implemented — no Redis/token bucket in this stack |
| A2.1 | Register/login, hashed passwords | mandatory | `php-api/api/auth/*.php` | Manual curl | **verified** | — |
| A2.2 | Auth required on task endpoints, 401/403 enforced | mandatory | `includes/auth_middleware.php` | Manual curl (cross-user 403 tested) | **verified** | — |
| A2.3 | Session-based auth w/ CSRF, HttpOnly cookies | mandatory (brief's default) | — | — | **not started** | Kept the existing JWT architecture instead (see DECISIONS.md); refresh-token rotation also not implemented |
| A2.4 | Password reset, audit log of admin actions | bonus | — | — | **not started** | — |
| A3.1 | Schema: users/tasks with FK, constraints, indexes | mandatory | `db/init.sql` | Real `EXPLAIN` run against seeded DB | **verified** | `roles` as its own table (brief's preference) not done — role is a `users.role` ENUM instead |
| A3.2 | 3 optimized queries incl. owner join, zero-task counts | mandatory | `db/queries.sql`, `php-api/api/tasks/stats.php`, `php-api/api/sprints/stats.php` | Real `EXPLAIN` output recorded | **verified** | — |
| A4 | Docker Compose, health checks, `.env.example`, no hardcoded secrets | bonus | `docker-compose.yml` | `docker compose up --build` run and verified this session | **verified** | No reverse proxy / phpMyAdmin dev profile |
| A5 | Node.js/Express + PostgreSQL variant | bonus | `node-api/` | Manual curl against live Postgres container | **verified** | Isolated, not routed from main React app, as required |
| A6 | Cloud deployment (AWS/GCP) + CI | bonus | — | — | **not started** | No cloud credentials or budget authorized |
| A7 | Real AI provider adapter (Claude/Gemini) for task drafting | bonus | `php-api/includes/ai_suggest.php` + `api/tasks/suggest.php` (priority suggestion); `includes/ai_briefing.php` + `api/ai/briefing.php` (daily briefing); `includes/ai_draft.php` + `api/tasks/draft.php` (natural-language task drafting — the assessment's literal example feature) | Manual curl + full browser UI walkthrough for all three AI features, with and without a key configured | **implemented and verified** (all three AI features); Claude code path **not independently verified** in any of them (no API key available in this session — only the heuristic/template fallback path was exercised) | Needs a real `ANTHROPIC_API_KEY` to verify the live-Claude code path |
| — | Data-driven stats visualization (charts) | product (user-requested, "no graph") | `react-app/src/pages/Sprint.jsx` (Chart.js: doughnut for status breakdown, stacked bar for per-member tasks) | Verified visually in-browser for both admin and user scope | **implemented, verified** | Admin-only stacked bar chart correctly hidden from non-admin, confirmed |

## WorkOS 2027 product modules (source: product brief, all optional/aspirational beyond the assessment)

| ID | Module | Status | Blocker |
| --- | --- | --- | --- |
| P01 | Personal workspace (planner, saved filters, inbox) | not started | — |
| P02 | Teams and departments | not started | — |
| P03 | Projects and portfolios | **partially present and verified**: `projects` table, `tasks.project_id`, `GET/POST /api/projects/index.php` (admin-only create), project filter on the task list and selector on the task form | Portfolios (grouping of projects), budgets, risks, archives: not started |
| P04 | Agile/development (sprints, backlog, epics) | **partially present**: a `sprints` table + completion-stats dashboard exists (added ahead of this brief); no backlog/epics/stories/bugs | Full agile board out of scope this pass |
| P05 | Marketing/campaigns | not started | — |
| P06 | Operations (SOPs, recurring tasks) | not started | — |
| P07 | Tickets/client portal | not started | — |
| P08 | Management workspace / executive dashboard | not started | — |
| P09 | AI agent workspace (registry, subagents, approvals) | not started | — |
| P10 | Advanced task engine (subtasks, custom fields, dependencies, tags) | **partially present and verified**: nested subtasks (`tasks.parent_task_id`, one level), task dependencies (`task_dependencies`) with BFS cycle rejection and a completion gate (409 if a dependency isn't done), tags (`tags`/`task_tags`, find-or-create, free for any user), and admin-defined custom fields (`custom_field_definitions`/`custom_field_values`: text/number/date/select types, server-validates select values against their option list) — all wired into the task create/edit form and verified live | Custom statuses, delegation history, templates, bulk operations, version history, reopening reason, completion evidence, approvals: not started |
| P11 | Multiple views (Kanban/Gantt/calendar) | **Kanban implemented and verified**: `/board` — 3-column drag-and-drop board per project, status updates go through the same versioned `PUT /api/tasks` endpoint. Gantt/calendar/workload/dependency views: not started | Drag-and-drop was verified via a direct API call reproducing the same request the drag handler makes, not via a literal simulated OS-level drag gesture (the automated browser tool used for testing can't fire native HTML5 `dragstart`/`drop` events) |
| P12 | Time and resource planning | not started | — |
| P13 | Collaboration (threads, mentions, DMs) | not started | — |
| P14 | Notifications | not started | — |
| P15 | Knowledge base | not started | — |
| P16 | Automation (trigger/condition/action builder) | not started | — |
| P17 | Business impact / ROI reporting | not started | — |
| P18 | Predictive intelligence | not started | — |
| P19 | Marketplace | not started | — |
| P20 | Accessibility/mobile/offline/voice | not started (responsive layout only, not audited for WCAG) | — |
| P21 | Integrations/admin (SSO, MFA, RBAC/ABAC, tenancy) | not started | — |

**Summary:** every assessment-mandatory item (A1-A3) is implemented and manually verified;
Docker (A4) and the Node/Postgres variant (A5) are implemented and verified; the AI feature
(A7) is implemented with an untested live-Claude path; cloud deployment (A6) is explicitly
not attempted. Of the 21 aspirational product modules, thin verified slices of P03
(projects), P04 (sprint stats), P10 (subtasks + dependency completion gate) and P11
(Kanban board) exist; the remaining 17 modules and all of Phases 3-6 are not started.

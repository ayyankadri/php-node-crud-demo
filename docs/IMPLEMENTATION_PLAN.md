# Implementation Plan

This repo started as a direct submission for the PHP/MySQL/React practical assessment
(`php-api/`, `react-app/`, `node-api/` bonus variant). A later brief
(`WORKOS_2027_CODEX_IMPLEMENTATION.md`, supplied by the user, not committed here) asks for
this to be extended into a 21-module enterprise work-management platform ("WorkOS 2027")
across 6 phases, with agents, automation, multi-tenancy, and a dozen integrations.

**Honest framing:** that brief is a multi-week-to-multi-month build for a team. This plan
records what is actually implemented against it, phase by phase, and does not claim
anything beyond what was verified in this repository. The agreed approach (per the user)
is to keep building real, independently verified modules one at a time, in dependency
order, rather than stop at documentation or generate unverified scaffolding for all 21 at
once.

## Phase status

| Phase | Scope (per brief) | Status |
| --- | --- | --- |
| 0 | Repo audit, docs, architecture, scaffolding | **Done** (this doc + FEATURE_MATRIX/ARCHITECTURE/SECURITY/DECISIONS/TEST_REPORT) |
| 1 | Assessment A1-A3, React UI, migrations, auth, queries | **Mostly done** — see deviations in DECISIONS.md (plain SQL seed file instead of a migration runner; JWT retained instead of session+CSRF) |
| 2 | Docker, CI, audit/reset, advanced task engine, teams/projects, views | **Docker: done.** Projects (P03) + Kanban view (P11): **done, verified**. CI, audit log, advanced task engine (subtasks/custom fields), teams/departments: **not started** |
| 3 | Tickets, agile, marketing, operations, collaboration, time, capacity | **Not started** |
| 4 | AI draft, knowledge, automation engine, notifications, integrations | **Partially done** — a single AI suggestion endpoint exists (priority/status suggestion from title+description); no automation engine, notifications, or integration framework |
| 5 | Agents, subagents, predictive intelligence, simulation, marketplace | **Not started** |
| 6 | Node/Postgres variant, deployment runbook, hardening, final QA | Node/Postgres variant: **done** (bonus Task 5). Cloud deployment: **not attempted**, no credentials/budget authorized |

## What this pass actually changed (cumulative)

**Pass 1 (hardening + docs):**
1. Added this documentation ledger (Phase 0 requirement).
2. Hardened the REST contract: `422` for field-validation failures (previously `400`),
   keeping `400` only for malformed JSON; consistent error envelope
   `{"error": {"code", "message", "fields"}}`.
3. Added optimistic concurrency: a `version` integer column on `tasks`, required on
   `PUT`, returning `409` on a stale write instead of silently overwriting.

**Pass 2 (Projects + Kanban, P03/P11):**
4. Added a `projects` table (`id, name, description, created_by`) and `tasks.project_id`
   (nullable FK, `ON DELETE SET NULL`), with a composite index
   `(project_id, status)` for the Kanban board's grouped queries.
5. `GET/POST /api/projects/index.php` — any authenticated user can list projects (with a
   live `task_count`); only `admin` can create one.
6. `GET /api/tasks/index.php` now accepts `?project_id=` alongside `?status=`; create/
   update accept `project_id` in the body.
7. React: a `/board` route — a 3-column Kanban board (To do / In progress / Done) scoped
   to a selected project, drag-and-drop to change a task's status (writes through the
   same versioned `PUT /api/tasks` endpoint the Edit form uses), and a project picker on
   the task Add/Edit form.
8. Verified live: project CRUD, project-filtered task listing, drag-driven status change
   (verified via the same underlying API call the drag handler makes — see
   FEATURE_MATRIX.md's note on why a literal simulated OS drag gesture wasn't used), and
   creating a task with a project assignment end-to-end through the UI.

## Explicit non-goals of this pass

Still not implemented: teams/departments/portfolios (beyond a flat project list),
tickets, agile backlog/epics, automation builder, agent registry, multi-tenant SaaS,
SSO/MFA, marketplace, predictive intelligence, cloud deployment, CI, and an automated test
suite. Treat `FEATURE_MATRIX.md` as the source of truth for per-item status, not this
summary.

## Suggested next increment

The next highest-value, independently verifiable slice: a minimal `audit_events` table
(who changed what task/project, when) feeding a simple admin-only audit log view — small,
self-contained, and a real step toward P21 (admin/audit) without depending on anything not
already in place.

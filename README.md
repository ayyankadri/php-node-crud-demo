# Task Manager — PHP / MySQL / React Developer Practical Assessment

Submission for the GOQii PHP/MySQL/React Developer practical assessment (Tasks 1–3 core,
Tasks 4–5 and a lightweight Task 7 bonus attempted; Task 6 not attempted — see notes below).
Also adds a working sprint board with completion stats for both roles, beyond the brief.

A separate, much larger product brief ("WorkOS 2027") was later supplied asking to extend
this into a 21-module enterprise platform. See `docs/IMPLEMENTATION_PLAN.md`,
`docs/FEATURE_MATRIX.md`, `docs/ARCHITECTURE.md`, `docs/SECURITY.md`, `docs/DECISIONS.md`,
and `docs/TEST_REPORT.md` for an honest, item-by-item status against that brief — most of it
is explicitly **not implemented** (documented, not silently skipped); this pass focused on
hardening the existing assessment submission (REST error contract, optimistic concurrency).

## Stack

- **Backend:** PHP 8.2 (plain, no framework) — a JSON REST API, JWT-based auth, PDO/MySQL.
- **Database:** MySQL 8.
- **Frontend:** React 18 (Vite), React Router, Axios, hooks-based state management.
- **Bonus (Task 5):** Node.js/Express + PostgreSQL re-implementation of the authenticated,
  filtered, paginated task-listing endpoint.
- **Bonus (Task 4):** Full docker-compose stack — one command brings up everything.

## Quick start

```powershell
cp .env.example .env
docker compose up --build
```

- React app: http://localhost:3000
- PHP API: http://localhost:8080 (see `/index.php` for a route list)
- Node/Postgres bonus API: http://localhost:4000/health
- MySQL: localhost:3307, Postgres: localhost:5433

### Demo accounts (password `Password123!` for all)

- `admin@demo.com` — **Founder**, role `admin`, sees and manages every user's tasks
- `user@demo.com` — **Priya Natarajan**, role `user` · `user2@demo.com` — Second User, role `user`

## Task 1 — Full-stack CRUD (done)

- `php-api/api/tasks/index.php` — `GET` (list, with `?status=` filter and `?page=&limit=`
  pagination), `GET ?id=`, `POST`, `PUT ?id=`, `DELETE ?id=`.
- Fields: `title, description, status (todo/in-progress/done), priority (low/medium/high),
  due_date, user_id`.
- `react-app/src/pages/Tasks.jsx` — lists tasks, add/edit form, status/priority dropdowns,
  delete with confirm, loading state, error banner, pagination controls, status filter.
- Validation: required title, enum checks on status/priority, on both the PHP API (400s) and
  the React form (`required` fields); sensible status codes (200/201/400/401/403/404/405).

## Task 2 — Auth & authorization (done)

- `POST /api/auth/register.php`, `POST /api/auth/login.php` (bcrypt hash/verify via PHP's
  `password_hash`/`password_verify`).
- JWT-based auth (hand-rolled HS256 in `php-api/includes/jwt.php` — no external dependency,
  to keep the mechanics visible): `Authorization: Bearer <token>`, 2-hour expiry.
- Two roles: `admin` (sees/manages every task) and `user` (only their own); enforced both in
  the API (`require_role`, `assert_can_access` — 401/403) and in the React UI
  (`ProtectedRoute`, hidden Owner column/admin-only stats).
- Logout clears the token client-side; expired/invalid tokens return 401 and the Axios
  interceptor redirects to `/login`.
- Not implemented: refresh tokens, password reset flow, audit logging (out of scope for the
  time available — noted here rather than left silently undone, as the brief allows).

## Task 3 — Database design & query optimization (done)

- Schema: `db/init.sql` (MySQL DDL) — `users`, `tasks`, foreign key, and 3 indexes:
  `idx_tasks_user_status (user_id, status)`, `idx_tasks_status (status)`,
  `idx_tasks_due_date (due_date)`.
- `db/queries.sql` — the 3 queries the app actually runs (a user's tasks by status, an
  admin's all-tasks view with owner info, task counts per user), each with **real `EXPLAIN`
  output** (run against the seeded database, not guessed) and a short note on why that index
  was chosen and what it costs/saves.

## Task 4 — Docker (bonus, done)

- `docker-compose.yml` — `mysql`, `php-api`, `react-app`, plus the bonus `postgres` +
  `node-api`. All config via environment variables (`.env.example`), nothing hardcoded in
  the images. `docker compose up --build` brings up the whole thing from a clean clone.

## Task 5 — Node.js / PostgreSQL variant (bonus, done)

Re-implemented `GET /api/tasks` (authenticated, status-filtered, paginated task listing) in
`node-api/` using Express + `pg` against PostgreSQL (`db/init.postgres.sql` seeds an
equivalent schema/data). Notable differences from the PHP/MySQL version:

| | PHP + MySQL | Node.js + PostgreSQL |
| --- | --- | --- |
| Placeholders | `?` positional | `$1, $2, ...` positional |
| Pooling | `PDO` single connection (per-request) | `pg.Pool` (long-lived, shared across requests) |
| Auth middleware | `require_auth()` function, called per-script | Express middleware (`verifyToken`), chained via `router.get(path, verifyToken, handler)` |
| JWT library | Hand-rolled HS256 (`includes/jwt.php`) | `jsonwebtoken` npm package |
| Schema constraints | `ENUM` columns | `CHECK` constraints (Postgres has no native enum-by-default on plain columns in this schema) |

Both stacks share the same `JWT_SECRET`, so a token issued by one API's `/login` would
technically verify against the other — a deliberate illustration of JWT being
stateless/portable, not something the UI relies on.

## Sprint board & stats (beyond the brief)

Tasks belong to a `sprint` (`db/init.sql`: `sprints` table, `tasks.sprint_id`, seeded with an
active "Sprint 1" covering today's date). `GET /api/sprints/stats.php` returns a role-aware
rollup: an admin gets the sprint-wide completion % plus a per-team-member breakdown; a
regular user gets just their own completion %. Rendered at `/sprint` in the React app
(`Sprint & Stats` nav link) with a progress bar per person.

## Task 7 — AI agent feature (lightweight version attempted)

`POST /api/tasks/suggest.php` (`php-api/includes/ai_suggest.php`) takes a task's title +
description and returns a suggested `priority` and whether it reads as already done, with a
one-line rationale — wired into the React "Add/Edit task" form as an **✨ AI suggest
priority** button that pre-fills the Priority dropdown.

- If `ANTHROPIC_API_KEY` is set (see `.env.example`), it calls the real Claude Messages API
  with a short prompt asking for strict JSON (`{"priority", "looks_done", "rationale"}`) and
  parses that response.
- With no key configured, it falls back to a deterministic keyword heuristic (urgency words
  like "urgent"/"critical"/"bug" → high priority; "minor"/"cleanup"/"docs" → low; "done"/
  "completed" → marks it as possibly already finished) — so the feature works in the demo
  without requiring a live API key, and the response always says which path (`"source":
  "claude"` or `"heuristic"`) produced the suggestion.

## Task 6 — Cloud deployment (not attempted)

Not attempted given the time available. The Dockerized stack (Task 4) is designed to be a
direct lift onto AWS (ECS/Fargate or EC2 + RDS for MySQL) or GCP (Cloud Run + Cloud SQL)
with no code changes — only environment variables and a managed DB connection string differ.

## Task 7 — AI agent feature (not attempted)

Not attempted given the time available. The natural fit would be: on task creation, send the
title (and description, if present) to the Claude API asking it to suggest a `priority` and
category, parse the JSON response, and pre-fill those fields in the React form for the user
to accept or override.

## Project layout

```
php-api/      PHP 8.2 JSON REST API (Tasks 1-3)
react-app/    React 18 + Vite frontend (Tasks 1-2)
node-api/     Node.js/Express + PostgreSQL bonus variant (Task 5)
db/
  init.sql           MySQL schema + seed data
  init.postgres.sql  PostgreSQL schema + seed data (bonus stack)
  queries.sql        Task 3: optimized queries + EXPLAIN output
docker-compose.yml   Task 4: full stack in one command
```

## Time spent

Roughly one focused session: schema + PHP API + JWT (~40%), React frontend (~30%),
Docker wiring + end-to-end debugging (~20%), query optimization writeup + docs (~10%).

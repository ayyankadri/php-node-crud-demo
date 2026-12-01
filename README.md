# Task Manager — PHP / MySQL / React Developer Practical Assessment

Submission for the GOQii PHP/MySQL/React Developer practical assessment. All three core
tasks (1–3) are done; three of the four bonus tasks (4, 5, 7) are done; Task 6 (cloud
deployment) was not attempted. Beyond the brief, this also grew into sprint tracking with
charts, a Projects/Kanban board, subtasks + dependencies with a completion gate, tags, and
admin-defined custom fields — see "Beyond the brief" below.

## Assessment completion table

| Task | What | Status |
| --- | --- | --- |
| 1 | Full-stack CRUD (PHP REST API + MySQL + React) | **Done** |
| 2 | Auth & authorization (JWT, roles, protected routes) | **Done** |
| 3 | Database design & query optimization (schema, 3 queries, real `EXPLAIN`) | **Done** |
| 4 | Docker (bonus) | **Done** |
| 5 | Node.js/PostgreSQL variant (bonus) | **Done** |
| 6 | Cloud deployment (bonus) | **Not attempted** — no cloud credentials/budget available; see note below |
| 7 | AI feature (bonus) | **Done** — three AI features, not just one (see below) |

## Stack

- **Backend:** PHP 8.2 (plain, no framework) — a JSON REST API, JWT-based auth, PDO/MySQL.
- **Database:** MySQL 8.
- **Frontend:** React 18 (Vite), React Router, Axios, Bootstrap 5 + Bootstrap Icons, Chart.js.
- **Bonus (Task 5):** Node.js/Express + PostgreSQL re-implementation of the authenticated,
  filtered, paginated task-listing endpoint.
- **Bonus (Task 4):** Full docker-compose stack (5 services) — one command brings up everything.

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

## Task 1 — Full-stack CRUD

- `php-api/api/tasks/index.php` — `GET` (list, with `?status=`/`?project_id=` filters and
  `?page=&limit=` pagination), `GET ?id=`, `POST`, `PUT ?id=`, `DELETE ?id=`.
- Fields: `title, description, status (todo/in-progress/done), priority (low/medium/high),
  due_date, user_id`, plus (see "Beyond the brief") `project_id`, `parent_task_id`, tags,
  and custom field values.
- `react-app/src/pages/Tasks.jsx` — lists tasks, add/edit form, status/priority dropdowns,
  delete with confirm, loading state, error banner, pagination controls, status filter.
- Validation: required title, enum checks on status/priority, on both the PHP API (`422`
  with field-level errors) and the React form (`required` fields); sensible REST status
  codes (`200/201/400/401/403/404/409/422/405`).
- Optimistic concurrency: every task carries a `version`; a stale update returns `409`
  instead of silently overwriting a concurrent edit.

## Task 2 — Auth & authorization

- `POST /api/auth/register.php`, `POST /api/auth/login.php` (bcrypt hash/verify via PHP's
  `password_hash`/`password_verify`).
- JWT-based auth (hand-rolled HS256 in `php-api/includes/jwt.php` — no external dependency,
  to keep the mechanics visible): `Authorization: Bearer <token>`, 2-hour expiry.
- Two roles: `admin` (sees/manages every task) and `user` (only their own); enforced both in
  the API (`require_role`, `assert_can_access` — `401`/`403`) and in the React UI
  (`ProtectedRoute`, hidden Owner column/admin-only panels).
- Logout clears the token client-side; expired/invalid tokens return `401` and the Axios
  interceptor redirects to `/login`.
- Not implemented: refresh tokens, password reset flow, audit logging (out of scope for the
  time available — noted here rather than left silently undone, as the brief allows).

## Task 3 — Database design & query optimization

- Schema: `db/init.sql` (MySQL DDL) — see `docs/ARCHITECTURE.md` for the full ER diagram
  (users, tasks, sprints, projects, task_dependencies, tags, custom fields).
- `db/queries.sql` — the 3 queries the app actually runs (a user's tasks by status, an
  admin's all-tasks view with owner info, task counts per user), each with **real `EXPLAIN`
  output** (run against the seeded database, not guessed) and a note on why that index was
  chosen and what it costs/saves.

## Task 4 — Docker (bonus)

- `docker-compose.yml` — `mysql`, `php-api`, `react-app`, plus the bonus `postgres` +
  `node-api` (5 services total). All config via environment variables (`.env.example`),
  nothing hardcoded in the images. `docker compose up --build` brings up the whole thing
  from a clean clone.

## Task 5 — Node.js / PostgreSQL variant (bonus)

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

## Task 6 — Cloud deployment (bonus, not attempted)

Not attempted — no cloud credentials or budget were available/authorized. The Dockerized
stack (Task 4) is designed to be a direct lift onto AWS (ECS/Fargate or EC2 + RDS for MySQL)
or GCP (Cloud Run + Cloud SQL) with no code changes — only environment variables and a
managed DB connection string differ.

## Task 7 — AI feature (bonus) — three features, not just one

1. **Priority suggestion** — `POST /api/tasks/suggest.php` (`includes/ai_suggest.php`) takes
   a task's title + description and returns a suggested `priority` and whether it reads as
   already done, with a one-line rationale. Wired into the task form as an **✨ AI suggest
   priority** button.
2. **Natural-language task drafting** (the brief's own literal example) — `POST
   /api/tasks/draft.php` (`includes/ai_draft.php`) turns a sentence like *"urgent: fix the
   checkout bug by friday"* into a structured draft (title, priority, parsed due date) that
   pre-fills the Add Task form for review — nothing is ever saved automatically.
3. **AI daily briefing** — `GET /api/ai/briefing.php` (`includes/ai_briefing.php`) computes
   real overdue/due-today/in-progress counts (scoped to the viewer's role) and generates a
   2–3 sentence natural-language summary, shown on the Sprint & Stats page.

All three call the real **Claude Messages API** when `ANTHROPIC_API_KEY` is set (see
`.env.example`), with strict-JSON prompts and server-side parsing/validation. Without a key,
each falls back to a deterministic heuristic/template that still reflects the real data, so
the feature is demoable without a live key — the response always states which path
(`"source": "claude"` or `"heuristic"`) produced it. *(The Claude code path itself was not
independently verified in this environment — no API key was available — only the
heuristic/template fallback paths were exercised; see `docs/TEST_REPORT.md`.)*

## Beyond the brief

Built after the core assessment, as further demonstration of full-stack ability:

- **Sprint tracking & charts** — tasks belong to a sprint; `GET /api/sprints/stats.php`
  returns a role-aware rollup (admin: sprint-wide + per-member; user: own progress only),
  rendered at `/sprint` with Chart.js (a doughnut for status breakdown, a stacked bar per
  team member for admins).
- **Projects + Kanban board** — tasks can be grouped under a project; a 3-column
  drag-and-drop board at `/board` changes status through the same versioned update endpoint
  the edit form uses.
- **Subtasks & dependencies** — one level of nested subtasks with a live progress badge;
  task dependencies with a real **completion gate** (`409` if a dependency isn't done yet)
  and **cycle detection** (BFS-rejected circular dependencies).
- **Tags & admin-defined custom fields** — free-form tags (find-or-create) and admin-defined
  custom fields (text/number/date/select, server-validated), both editable from the task
  form.
- **Bootstrap 5 UI** — the whole frontend restyled with Bootstrap + Bootstrap Icons.

All of the above is implemented and manually verified live via the running Docker stack —
see `docs/TEST_REPORT.md` for the actual evidence, not just a claim.

## Project layout

```
php-api/      PHP 8.2 JSON REST API (tasks, auth, sprints, projects, tags, custom fields, AI)
react-app/    React 18 + Vite frontend (Bootstrap 5, Chart.js)
node-api/     Node.js/Express + PostgreSQL bonus variant (Task 5)
db/
  init.sql           MySQL schema + seed data
  init.postgres.sql  PostgreSQL schema + seed data (bonus stack)
  queries.sql        Task 3: optimized queries + EXPLAIN output
docs/         implementation plan, feature matrix, architecture (+ ER diagram), security,
              decisions, test report — see docs/FEATURE_MATRIX.md for full, honest status
docker-compose.yml   Task 4: full stack (5 services) in one command
```

## Design decisions & tradeoffs

See `docs/DECISIONS.md` for the reasoning behind each deliberate deviation (JWT over session
cookies, plain PHP over a framework, ENUM over a roles table, tags open to any user vs.
custom fields admin-only, etc.) — written for the face-to-face code walkthrough.

## Time spent

Not tracked precisely across the full build (core assessment + the extensions above); the
core assessment (Tasks 1–3 + Docker + Node/Postgres variant) was the first focused pass,
roughly: schema + PHP API + JWT (~40%), React frontend (~30%), Docker wiring + end-to-end
debugging (~20%), query optimization writeup + docs (~10%). Everything under "Beyond the
brief" and the AI drafting/briefing features were built and verified in subsequent passes.

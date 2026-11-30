# Test Report

**Honest framing:** there is no automated test suite (PHPUnit/Pest, Vitest, Playwright) in
this repo yet — see FEATURE_MATRIX.md, item A1.1. Everything below is manual verification
performed in this session, against the real running Docker stack (MySQL/Postgres included),
not mocked or fabricated. Commands and observed results are recorded as evidence.

## Environment

`docker compose up --build` — mysql, php-api, react-app, postgres, node-api all started and
reported healthy. Tested at `http://localhost:8080` (PHP API), `http://localhost:3000`
(React), `http://localhost:4000` (Node/Postgres bonus).

## Auth & authorization

| Check | Result |
| --- | --- |
| Login with correct credentials (`admin@demo.com`) | `200`, JWT returned, decodes to correct role |
| Login with wrong password | `401 {"error":{"code":"invalid_credentials",...}}` |
| Register with missing/short password | `422` with `fields.password` message |
| Register with duplicate email | `409 {"error":{"code":"conflict",...}}` |
| Call `/api/tasks/index.php` with no `Authorization` header | `401` |
| User A calls `GET /api/tasks/index.php?id=<User B's task>` | `403 forbidden` |
| User (non-admin) calls `/api/tasks/stats.php` | `403 forbidden` |
| Admin calls the same | `200`, per-user counts returned |

## CRUD + validation

| Check | Result |
| --- | --- |
| Create task with invalid `priority` | `422` with `fields.priority` message (previously `400`, generic) |
| Create task with empty `due_date` | `201`, stored as `NULL` (regression test for a bug found and fixed earlier this project) |
| List with `?status=` filter + `?page=&limit=` | Correct filtered subset + accurate `pagination.total`/`total_pages` |
| Update task with correct `version` | `200`, `version` incremented (1 → 2) |
| Update task with stale `version` (sent `1` after it was already bumped to `2`) | `409 conflict` — verified via direct curl in this session |
| Update racing write (version matches at the check but another request updates first) | Handled via `WHERE id = ? AND version = ?` + `rowCount() === 0` check — not separately load-tested for the exact race window, but the SQL-level guard is correct by construction (atomic compare-and-swap in the UPDATE itself) |
| Delete task as owner | `200 {"success":true}` |
| Delete another user's task | `403` (blocked before reaching DELETE) |

## React UI (manual browser testing, this session)

- Login (admin and regular user) → redirects to task list, correct role badge shown.
- Task list: status filter, pagination (Prev/Next), admin-only Owner column — all verified
  visually and via `read_page`/screenshot.
- Add task → AI suggest button → priority auto-filled from heuristic suggestion → create →
  appears in list.
- Edit task (round-tripping `version`) → update succeeds with no 409 on a freshly-loaded
  task — confirms the optimistic-concurrency field is wired through the form correctly.
- Delete: button click reaches the handler; the native `confirm()` dialog auto-dismisses in
  the automated browser used for testing (not a product bug — confirmed via direct API
  delete call instead).
- Sprint & Stats page: progress bar + per-member breakdown rendered correctly for admin;
  own-progress-only view rendered correctly for a regular user.
- Role-based route protection: non-admin cannot see admin-only UI elements (Owner column,
  per-member stats table).

## Database

- `EXPLAIN` run for real against the seeded database for all 3 optimized queries in
  `db/queries.sql`; output transcribed verbatim (not guessed) — see that file for the actual
  `type`/`key`/`Extra` columns returned.
- Verified foreign key behavior: deleting a user cascades to their tasks (`ON DELETE
  CASCADE`); deleting a sprint sets `tasks.sprint_id` to `NULL` (`ON DELETE SET NULL`) —
  verified via schema inspection, not separately exercised with a live delete in this pass.

## Projects & Kanban board (P03/P11)

| Check | Result |
| --- | --- |
| `GET /api/projects/index.php` | `200`, returns both seeded projects with live `task_count` |
| `GET /api/tasks/index.php?project_id=1` | Returns only that project's tasks, correctly scoped by role |
| Non-admin `POST /api/projects/index.php` | `403 forbidden` — verified via curl |
| Create project via React UI ("Mobile App") | Appears immediately in the project selector, auto-selected |
| Create task with a project assigned, via the Add-task form's new Project dropdown | Task appears in that project's Kanban "To do" column after navigating to `/board` |
| Drag-and-drop status change | **Underlying API call verified directly** (fetch task → PUT with new status + matching version → `200`, version incremented, board re-fetch shows the task in the new column). A literal simulated mouse drag via the automated browser tool did **not** trigger the move — HTML5's native Drag and Drop API listens for `dragstart`/`dragover`/`drop` events that a synthetic OS-level mouse-down/move/up sequence doesn't fire. This is a testing-tool limitation, not a verified product defect, but it means the drag *gesture* itself (as opposed to the status-change logic it triggers) has not been exercised by a real user action in this session. |

## Node.js / PostgreSQL bonus variant

- `/health` returns `200`.
- Login issues a valid JWT against the Postgres-backed `users` table.
- `GET /api/tasks` (admin and user scope, with `?status=` filter) returns correctly scoped,
  paginated results — verified via curl.

## Known untested paths

- The live-Claude code path in `ai_suggest.php` (`ANTHROPIC_API_KEY` set) — no key was
  available in this session; only the heuristic fallback was exercised.
- Rate limiting, CSRF, MFA, SSO — not implemented, so nothing to test (see SECURITY.md).
- No load testing / performance baseline has been established (dataset is the small seed
  set only).
- The Kanban board's actual drag **gesture** (as distinct from the status-change API call
  it triggers) — see the Projects & Kanban section above.

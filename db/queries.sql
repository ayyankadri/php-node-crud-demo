-- Task 3 — optimized queries actually used by the app, with indexing notes.
-- Run against the seeded `taskmanager` database (see init.sql).

-- =====================================================================
-- Query 1: a user's own tasks filtered by status (used by GET /api/tasks?status=...)
-- =====================================================================
SELECT * FROM tasks
WHERE user_id = 2 AND status = 'todo'
ORDER BY due_date IS NULL, due_date ASC;

-- Index used: idx_tasks_user_status (user_id, status)
-- A composite index with user_id first means the engine narrows to one user's
-- rows, then to that status, in a single index range scan instead of a full
-- table scan + filter. Column order matters: (user_id, status) serves this
-- query; (status, user_id) would not, since user_id is the more selective,
-- always-present predicate (every request is scoped to a user) while status
-- is optional.
--
-- EXPLAIN (actually run against the seeded database, MySQL 8.0):
--   id | select_type | table | type | possible_keys                        | key                   | key_len | ref         | rows | Extra
--   1  | SIMPLE      | tasks | ref  | idx_tasks_user_status,idx_tasks_status | idx_tasks_user_status | 5       | const,const | 1    | Using index condition; Using filesort
-- `type: ref` (index lookup, not `ALL`/full scan) confirms the composite
-- index is used over the single-column idx_tasks_status, because MySQL's
-- optimizer picks the index that narrows the row estimate furthest. "Using
-- filesort" is for the ORDER BY due_date and is acceptable here since the
-- per-user result set is small; it would be worth extending the index to
-- (user_id, status, due_date) if task lists grew large.


-- =====================================================================
-- Query 2: admin's view of all tasks with owner info (used by GET /api/tasks as admin)
-- =====================================================================
SELECT t.*, u.name AS owner_name, u.email AS owner_email
FROM tasks t
JOIN users u ON u.id = t.user_id
WHERE t.status = 'in-progress'
ORDER BY t.created_at DESC
LIMIT 10 OFFSET 0;

-- Index used: idx_tasks_status (status) for the WHERE filter, users.PRIMARY
-- for the join lookup (u.id is the primary key, so the JOIN is a fast
-- indexed lookup per row rather than a nested scan of the whole users table).
--
-- EXPLAIN (actually run):
--   id | select_type | table | type   | possible_keys                        | key              | rows | Extra
--   1  | SIMPLE      | t     | ref    | idx_tasks_user_status,idx_tasks_status | idx_tasks_status | 2    | Using index condition; Using filesort
--   1  | SIMPLE      | u     | eq_ref | PRIMARY                               | PRIMARY          | 1    | NULL
-- `eq_ref` on `u` is the best possible join type (one matching row per
-- outer row, by primary key). "Using filesort" comes from ORDER BY
-- t.created_at DESC on a non-covering index; an index on (status,
-- created_at) would remove it if this query becomes a hot path at scale.


-- =====================================================================
-- Query 3: task counts per user (admin dashboard — GET /api/tasks/stats.php)
-- =====================================================================
SELECT u.id, u.name, u.email,
       COUNT(t.id) AS task_count,
       SUM(t.status = 'done') AS done_count,
       SUM(t.status = 'todo') AS todo_count,
       SUM(t.status = 'in-progress') AS in_progress_count
FROM users u
LEFT JOIN tasks t ON t.user_id = u.id
GROUP BY u.id, u.name, u.email
ORDER BY task_count DESC;

-- Index used: idx_tasks_user_status (leading column user_id) serves the join
-- condition `t.user_id = u.id` from the users side; users.PRIMARY drives the
-- outer loop. A LEFT JOIN is required (not INNER) so users with zero tasks
-- still appear with task_count = 0.
--
-- EXPLAIN (actually run):
--   id | select_type | table | type | possible_keys         | key                   | rows | Extra
--   1  | SIMPLE      | u     | ALL  | NULL                  | NULL                  | 3    | Using temporary; Using filesort
--   1  | SIMPLE      | t     | ref  | idx_tasks_user_status | idx_tasks_user_status | 2    | Using index
-- `u` is a full scan here, which is fine: the users table is small and every
-- row is needed for the report regardless of an index. The join side (`t`)
-- uses the composite index and "Using index" shows it's a covering index
-- for this join (no row lookup needed beyond the index itself). "Using
-- temporary; Using filesort" is from the GROUP BY + ORDER BY combination,
-- expected and acceptable for an admin-only, low-frequency reporting query.

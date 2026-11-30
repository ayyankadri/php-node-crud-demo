<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

function fetch_task_or_404(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $task = $stmt->fetch();
    if (!$task) {
        error_response(404, 'not_found', 'Task not found');
    }
    return $task;
}

function assert_can_access(array $user, array $task): void
{
    // A user may only act on their own tasks; an admin may act on any task.
    if ($user['role'] !== 'admin' && (int) $task['user_id'] !== (int) $user['id']) {
        error_response(403, 'forbidden', 'You do not have access to this task');
    }
}

/** Dependencies of a task that are not yet done (the completion-gate check). */
function fetch_incomplete_dependencies(PDO $pdo, int $taskId): array
{
    $stmt = $pdo->prepare(
        "SELECT d.title, d.status FROM task_dependencies td
         JOIN tasks d ON d.id = td.depends_on_task_id
         WHERE td.task_id = ? AND d.status != 'done'"
    );
    $stmt->execute([$taskId]);
    return $stmt->fetchAll();
}

/** All dependencies of a task (for display, not just the incomplete ones). */
function fetch_dependencies(PDO $pdo, int $taskId): array
{
    $stmt = $pdo->prepare(
        'SELECT d.id, d.title, d.status FROM task_dependencies td
         JOIN tasks d ON d.id = td.depends_on_task_id
         WHERE td.task_id = ? ORDER BY d.id'
    );
    $stmt->execute([$taskId]);
    return $stmt->fetchAll();
}

function fetch_subtasks(PDO $pdo, int $parentId): array
{
    $stmt = $pdo->prepare('SELECT id, title, status, priority FROM tasks WHERE parent_task_id = ? ORDER BY id');
    $stmt->execute([$parentId]);
    return $stmt->fetchAll();
}

switch ($method) {
    case 'GET':
        if ($id !== null) {
            $task = fetch_task_or_404($pdo, $id);
            assert_can_access($user, $task);
            $task['subtasks'] = fetch_subtasks($pdo, $id);
            $task['dependencies'] = fetch_dependencies($pdo, $id);
            $task['blocked'] = count(fetch_incomplete_dependencies($pdo, $id)) > 0;
            json_response(200, $task);
        }

        // List with optional status + project + parent filter, and pagination.
        // By default only top-level tasks are listed (subtasks are fetched via
        // ?parent_id= or nested under their parent in the single-task response).
        $status = $_GET['status'] ?? null;
        $projectId = isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null;
        $parentId = isset($_GET['parent_id']) && $_GET['parent_id'] !== '' ? (int) $_GET['parent_id'] : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $validStatuses = ['todo', 'in-progress', 'done'];
        if ($status !== null && !in_array($status, $validStatuses, true)) {
            error_response(422, 'validation_failed', 'Invalid status filter', ['status' => 'must be one of: todo, in-progress, done']);
        }

        if ($user['role'] === 'admin') {
            // Admin sees every user's tasks, with the owner's name/email attached
            $sql = 'SELECT t.*, u.name AS owner_name, u.email AS owner_email
                    FROM tasks t JOIN users u ON u.id = t.user_id';
            $countSql = 'SELECT COUNT(*) AS total FROM tasks t';
            $conditions = [$parentId !== null ? 't.parent_task_id = ?' : 't.parent_task_id IS NULL'];
            $params = $parentId !== null ? [$parentId] : [];
            if ($status !== null) {
                $conditions[] = 't.status = ?';
                $params[] = $status;
            }
            if ($projectId !== null) {
                $conditions[] = 't.project_id = ?';
                $params[] = $projectId;
            }
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
            $countSql .= ' WHERE ' . implode(' AND ', $conditions);
            $sql .= ' ORDER BY t.created_at DESC LIMIT ? OFFSET ?';
        } else {
            // Regular user: only their own tasks
            $conditions = ['user_id = ?', $parentId !== null ? 'parent_task_id = ?' : 'parent_task_id IS NULL'];
            $params = [$user['id']];
            if ($parentId !== null) {
                $params[] = $parentId;
            }
            if ($status !== null) {
                $conditions[] = 'status = ?';
                $params[] = $status;
            }
            if ($projectId !== null) {
                $conditions[] = 'project_id = ?';
                $params[] = $projectId;
            }
            $sql = 'SELECT * FROM tasks WHERE ' . implode(' AND ', $conditions);
            $countSql = 'SELECT COUNT(*) AS total FROM tasks WHERE ' . implode(' AND ', $conditions);
            $sql .= ' ORDER BY due_date IS NULL, due_date ASC LIMIT ? OFFSET ?';
        }

        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetch()['total'];

        $stmt = $pdo->prepare($sql);
        foreach ($params as $i => $value) {
            $stmt->bindValue($i + 1, $value);
        }
        $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $tasks = $stmt->fetchAll();

        // Attach subtask counts in one query rather than N+1 per row.
        if ($tasks) {
            $ids = array_column($tasks, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $countStmt = $pdo->prepare(
                "SELECT parent_task_id, COUNT(*) AS cnt, SUM(status = 'done') AS done_cnt
                 FROM tasks WHERE parent_task_id IN ({$placeholders}) GROUP BY parent_task_id"
            );
            $countStmt->execute($ids);
            $subtaskCounts = [];
            foreach ($countStmt->fetchAll() as $row) {
                $subtaskCounts[(int) $row['parent_task_id']] = ['total' => (int) $row['cnt'], 'done' => (int) $row['done_cnt']];
            }
            foreach ($tasks as &$t) {
                $t['subtask_count'] = $subtaskCounts[(int) $t['id']] ?? ['total' => 0, 'done' => 0];
            }
            unset($t);
        }

        json_response(200, [
            'data' => $tasks,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => (int) ceil($total / $limit),
            ],
        ]);
        break;

    case 'POST':
        $body = get_json_body();
        $title = trim($body['title'] ?? '');
        $status = $body['status'] ?? 'todo';
        $priority = $body['priority'] ?? 'medium';

        $fieldErrors = [];
        if ($title === '') {
            $fieldErrors['title'] = 'is required';
        }
        if (!in_array($status, ['todo', 'in-progress', 'done'], true)) {
            $fieldErrors['status'] = 'must be one of: todo, in-progress, done';
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $fieldErrors['priority'] = 'must be one of: low, medium, high';
        }
        if (!empty($fieldErrors)) {
            error_response(422, 'validation_failed', 'One or more fields are invalid', $fieldErrors);
        }

        // A task's owner is always the authenticated user who created it,
        // unless an admin explicitly assigns it to someone else.
        $ownerId = $user['id'];
        if ($user['role'] === 'admin' && !empty($body['user_id'])) {
            $ownerId = (int) $body['user_id'];
        }

        // Default new tasks onto the sprint currently in progress, if any.
        $sprintId = array_key_exists('sprint_id', $body) && $body['sprint_id'] !== ''
            ? (int) $body['sprint_id']
            : null;
        if ($sprintId === null) {
            $activeSprint = $pdo->query(
                'SELECT id FROM sprints WHERE CURDATE() BETWEEN start_date AND end_date ORDER BY start_date DESC LIMIT 1'
            )->fetch();
            $sprintId = $activeSprint['id'] ?? null;
        }

        $projectId = !empty($body['project_id']) ? (int) $body['project_id'] : null;

        $parentTaskId = !empty($body['parent_task_id']) ? (int) $body['parent_task_id'] : null;
        if ($parentTaskId !== null) {
            $parent = fetch_task_or_404($pdo, $parentTaskId);
            assert_can_access($user, $parent);
            // A subtask inherits its parent's project/sprint by default, so it
            // shows up in the same Kanban board / sprint rollup as its parent.
            if ($projectId === null) {
                $projectId = $parent['project_id'];
            }
            if (!array_key_exists('sprint_id', $body)) {
                $sprintId = $parent['sprint_id'];
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, status, priority, due_date, user_id, sprint_id, project_id, parent_task_id, version)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            $title,
            $body['description'] ?? null,
            $status,
            $priority,
            empty($body['due_date']) ? null : $body['due_date'],
            $ownerId,
            $sprintId,
            $projectId,
            $parentTaskId,
        ]);
        $newId = (int) $pdo->lastInsertId();

        // Optional initial dependencies (an array of task ids this task depends on).
        if (!empty($body['depends_on']) && is_array($body['depends_on'])) {
            $depStmt = $pdo->prepare('INSERT IGNORE INTO task_dependencies (task_id, depends_on_task_id) VALUES (?, ?)');
            foreach ($body['depends_on'] as $depId) {
                $depId = (int) $depId;
                if ($depId > 0 && $depId !== $newId) {
                    $depTask = $pdo->prepare('SELECT id FROM tasks WHERE id = ?');
                    $depTask->execute([$depId]);
                    if ($depTask->fetch()) {
                        $depStmt->execute([$newId, $depId]);
                    }
                }
            }
        }

        $task = fetch_task_or_404($pdo, $newId);
        $task['subtasks'] = [];
        $task['dependencies'] = fetch_dependencies($pdo, $newId);
        $task['blocked'] = count(fetch_incomplete_dependencies($pdo, $newId)) > 0;
        json_response(201, $task);
        break;

    case 'PUT':
        if ($id === null) {
            error_response(400, 'bad_request', 'id is required');
        }
        $task = fetch_task_or_404($pdo, $id);
        assert_can_access($user, $task);

        $body = get_json_body();
        $title = trim($body['title'] ?? $task['title']);
        $status = $body['status'] ?? $task['status'];
        $priority = $body['priority'] ?? $task['priority'];

        $fieldErrors = [];
        if ($title === '') {
            $fieldErrors['title'] = 'cannot be empty';
        }
        if (!in_array($status, ['todo', 'in-progress', 'done'], true)) {
            $fieldErrors['status'] = 'must be one of: todo, in-progress, done';
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $fieldErrors['priority'] = 'must be one of: low, medium, high';
        }
        if (!empty($fieldErrors)) {
            error_response(422, 'validation_failed', 'One or more fields are invalid', $fieldErrors);
        }

        // Completion gate: a task can't move to "done" while it still has
        // incomplete dependencies. (Already-done tasks re-saved as "done" are
        // fine — this only blocks the todo/in-progress -> done transition.)
        if ($status === 'done' && $task['status'] !== 'done') {
            $incomplete = fetch_incomplete_dependencies($pdo, $id);
            if (!empty($incomplete)) {
                $names = implode(', ', array_map(fn($d) => $d['title'], $incomplete));
                error_response(
                    409,
                    'blocked_by_dependencies',
                    "This task can't be marked done until its dependencies are done: {$names}."
                );
            }
        }

        // Optimistic concurrency: the client must send back the version it last read.
        // A mismatch means someone else updated this task in between — reject rather
        // than silently clobbering their change.
        if (array_key_exists('version', $body) && (int) $body['version'] !== (int) $task['version']) {
            error_response(
                409,
                'conflict',
                'This task was changed by someone else since you loaded it. Reload and try again.'
            );
        }

        $projectId = array_key_exists('project_id', $body)
            ? (empty($body['project_id']) ? null : (int) $body['project_id'])
            : $task['project_id'];

        $stmt = $pdo->prepare(
            'UPDATE tasks SET title = ?, description = ?, status = ?, priority = ?, due_date = ?, project_id = ?, version = version + 1
             WHERE id = ? AND version = ?'
        );
        $stmt->execute([
            $title,
            $body['description'] ?? $task['description'],
            $status,
            $priority,
            array_key_exists('due_date', $body) ? (empty($body['due_date']) ? null : $body['due_date']) : $task['due_date'],
            $projectId,
            $id,
            $task['version'],
        ]);

        if ($stmt->rowCount() === 0) {
            // Lost the race between our read and this write (another client updated it
            // in the meantime, after we already checked the version above).
            error_response(409, 'conflict', 'This task was changed by someone else just now. Reload and try again.');
        }

        $updated = fetch_task_or_404($pdo, $id);
        $updated['subtasks'] = fetch_subtasks($pdo, $id);
        $updated['dependencies'] = fetch_dependencies($pdo, $id);
        $updated['blocked'] = count(fetch_incomplete_dependencies($pdo, $id)) > 0;
        json_response(200, $updated);
        break;

    case 'DELETE':
        if ($id === null) {
            error_response(400, 'bad_request', 'id is required');
        }
        $task = fetch_task_or_404($pdo, $id);
        assert_can_access($user, $task);

        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$id]);

        json_response(200, ['success' => true]);
        break;

    default:
        error_response(405, 'method_not_allowed', 'Method not allowed');
}

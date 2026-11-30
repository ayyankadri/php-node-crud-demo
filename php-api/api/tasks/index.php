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

switch ($method) {
    case 'GET':
        if ($id !== null) {
            $task = fetch_task_or_404($pdo, $id);
            assert_can_access($user, $task);
            json_response(200, $task);
        }

        // List with optional status + project filter, and pagination
        $status = $_GET['status'] ?? null;
        $projectId = isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null;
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
            $conditions = [];
            $params = [];
            if ($status !== null) {
                $conditions[] = 't.status = ?';
                $params[] = $status;
            }
            if ($projectId !== null) {
                $conditions[] = 't.project_id = ?';
                $params[] = $projectId;
            }
            if ($conditions) {
                $sql .= ' WHERE ' . implode(' AND ', $conditions);
                $countSql .= ' WHERE ' . implode(' AND ', $conditions);
            }
            $sql .= ' ORDER BY t.created_at DESC LIMIT ? OFFSET ?';
        } else {
            // Regular user: only their own tasks
            $sql = 'SELECT * FROM tasks WHERE user_id = ?';
            $countSql = 'SELECT COUNT(*) AS total FROM tasks WHERE user_id = ?';
            $params = [$user['id']];
            if ($status !== null) {
                $sql .= ' AND status = ?';
                $countSql .= ' AND status = ?';
                $params[] = $status;
            }
            if ($projectId !== null) {
                $sql .= ' AND project_id = ?';
                $countSql .= ' AND project_id = ?';
                $params[] = $projectId;
            }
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

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, status, priority, due_date, user_id, sprint_id, project_id, version) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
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
        ]);

        $task = fetch_task_or_404($pdo, (int) $pdo->lastInsertId());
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

        json_response(200, fetch_task_or_404($pdo, $id));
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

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
        json_response(404, ['error' => 'Task not found']);
    }
    return $task;
}

function assert_can_access(array $user, array $task): void
{
    // A user may only act on their own tasks; an admin may act on any task.
    if ($user['role'] !== 'admin' && (int) $task['user_id'] !== (int) $user['id']) {
        json_response(403, ['error' => 'You do not have access to this task']);
    }
}

switch ($method) {
    case 'GET':
        if ($id !== null) {
            $task = fetch_task_or_404($pdo, $id);
            assert_can_access($user, $task);
            json_response(200, $task);
        }

        // List with optional status filter + pagination
        $status = $_GET['status'] ?? null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $validStatuses = ['todo', 'in-progress', 'done'];
        if ($status !== null && !in_array($status, $validStatuses, true)) {
            json_response(400, ['error' => 'Invalid status filter']);
        }

        if ($user['role'] === 'admin') {
            // Admin sees every user's tasks, with the owner's name/email attached
            $sql = 'SELECT t.*, u.name AS owner_name, u.email AS owner_email
                    FROM tasks t JOIN users u ON u.id = t.user_id';
            $countSql = 'SELECT COUNT(*) AS total FROM tasks t';
            $params = [];
            if ($status !== null) {
                $sql .= ' WHERE t.status = ?';
                $countSql .= ' WHERE t.status = ?';
                $params[] = $status;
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

        if ($title === '') {
            json_response(400, ['error' => 'title is required']);
        }
        if (!in_array($status, ['todo', 'in-progress', 'done'], true)) {
            json_response(400, ['error' => 'Invalid status']);
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            json_response(400, ['error' => 'Invalid priority']);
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

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, status, priority, due_date, user_id, sprint_id) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $title,
            $body['description'] ?? null,
            $status,
            $priority,
            empty($body['due_date']) ? null : $body['due_date'],
            $ownerId,
            $sprintId,
        ]);

        $task = fetch_task_or_404($pdo, (int) $pdo->lastInsertId());
        json_response(201, $task);
        break;

    case 'PUT':
        if ($id === null) {
            json_response(400, ['error' => 'id is required']);
        }
        $task = fetch_task_or_404($pdo, $id);
        assert_can_access($user, $task);

        $body = get_json_body();
        $title = trim($body['title'] ?? $task['title']);
        $status = $body['status'] ?? $task['status'];
        $priority = $body['priority'] ?? $task['priority'];

        if ($title === '') {
            json_response(400, ['error' => 'title cannot be empty']);
        }
        if (!in_array($status, ['todo', 'in-progress', 'done'], true)) {
            json_response(400, ['error' => 'Invalid status']);
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            json_response(400, ['error' => 'Invalid priority']);
        }

        $stmt = $pdo->prepare(
            'UPDATE tasks SET title = ?, description = ?, status = ?, priority = ?, due_date = ? WHERE id = ?'
        );
        $stmt->execute([
            $title,
            $body['description'] ?? $task['description'],
            $status,
            $priority,
            array_key_exists('due_date', $body) ? (empty($body['due_date']) ? null : $body['due_date']) : $task['due_date'],
            $id,
        ]);

        json_response(200, fetch_task_or_404($pdo, $id));
        break;

    case 'DELETE':
        if ($id === null) {
            json_response(400, ['error' => 'id is required']);
        }
        $task = fetch_task_or_404($pdo, $id);
        assert_can_access($user, $task);

        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$id]);

        json_response(200, ['success' => true]);
        break;

    default:
        json_response(405, ['error' => 'Method not allowed']);
}

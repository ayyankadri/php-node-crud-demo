<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function dep_fetch_task(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $task = $stmt->fetch();
    return $task ?: null;
}

function dep_assert_can_access(array $user, array $task): void
{
    if ($user['role'] !== 'admin' && (int) $task['user_id'] !== (int) $user['id']) {
        error_response(403, 'forbidden', 'You do not have access to this task');
    }
}

/**
 * Does $fromId already (transitively) depend on $toId? If so, adding the
 * edge $toId -> $fromId (i.e. "$toId depends on $fromId" ... wait, called as:
 * would-be-cyclic($newDependsOnId, $taskId) asks: does $newDependsOnId
 * already depend on $taskId, directly or transitively? If yes, making
 * $taskId depend on $newDependsOnId would close a cycle.
 */
function creates_cycle(PDO $pdo, int $fromId, int $targetId): bool
{
    $visited = [];
    $queue = [$fromId];

    while ($queue) {
        $node = array_shift($queue);
        if ($node === $targetId) {
            return true;
        }
        if (isset($visited[$node])) {
            continue;
        }
        $visited[$node] = true;

        $stmt = $pdo->prepare('SELECT depends_on_task_id FROM task_dependencies WHERE task_id = ?');
        $stmt->execute([$node]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $next) {
            if (!isset($visited[$next])) {
                $queue[] = (int) $next;
            }
        }
    }

    return false;
}

switch ($method) {
    case 'GET':
        $taskId = (int) ($_GET['task_id'] ?? 0);
        if (!$taskId) {
            error_response(400, 'bad_request', 'task_id is required');
        }
        $task = dep_fetch_task($pdo, $taskId);
        if (!$task) {
            error_response(404, 'not_found', 'Task not found');
        }
        dep_assert_can_access($user, $task);

        $stmt = $pdo->prepare(
            'SELECT d.id, d.title, d.status FROM task_dependencies td
             JOIN tasks d ON d.id = td.depends_on_task_id
             WHERE td.task_id = ? ORDER BY d.id'
        );
        $stmt->execute([$taskId]);
        json_response(200, $stmt->fetchAll());
        break;

    case 'POST':
        $body = get_json_body();
        $taskId = (int) ($body['task_id'] ?? 0);
        $dependsOnId = (int) ($body['depends_on_task_id'] ?? 0);

        if (!$taskId || !$dependsOnId) {
            error_response(422, 'validation_failed', 'One or more fields are invalid', [
                'task_id' => !$taskId ? 'is required' : null,
                'depends_on_task_id' => !$dependsOnId ? 'is required' : null,
            ]);
        }
        if ($taskId === $dependsOnId) {
            error_response(422, 'validation_failed', 'A task cannot depend on itself', ['depends_on_task_id' => 'must differ from task_id']);
        }

        $task = dep_fetch_task($pdo, $taskId);
        if (!$task) {
            error_response(404, 'not_found', 'Task not found');
        }
        dep_assert_can_access($user, $task);

        $dependsOnTask = dep_fetch_task($pdo, $dependsOnId);
        if (!$dependsOnTask) {
            error_response(404, 'not_found', 'The task it should depend on was not found');
        }
        dep_assert_can_access($user, $dependsOnTask);

        if (creates_cycle($pdo, $dependsOnId, $taskId)) {
            error_response(
                422,
                'dependency_cycle',
                'That would create a circular dependency (this task already depends on it, directly or indirectly).'
            );
        }

        $stmt = $pdo->prepare('INSERT IGNORE INTO task_dependencies (task_id, depends_on_task_id) VALUES (?, ?)');
        $stmt->execute([$taskId, $dependsOnId]);

        json_response(201, ['success' => true]);
        break;

    case 'DELETE':
        $taskId = (int) ($_GET['task_id'] ?? 0);
        $dependsOnId = (int) ($_GET['depends_on_task_id'] ?? 0);
        if (!$taskId || !$dependsOnId) {
            error_response(400, 'bad_request', 'task_id and depends_on_task_id are required');
        }

        $task = dep_fetch_task($pdo, $taskId);
        if (!$task) {
            error_response(404, 'not_found', 'Task not found');
        }
        dep_assert_can_access($user, $task);

        $stmt = $pdo->prepare('DELETE FROM task_dependencies WHERE task_id = ? AND depends_on_task_id = ?');
        $stmt->execute([$taskId, $dependsOnId]);

        json_response(200, ['success' => true]);
        break;

    default:
        error_response(405, 'method_not_allowed', 'Method not allowed');
}

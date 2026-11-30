<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id !== null) {
            $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $project = $stmt->fetch();
            if (!$project) {
                error_response(404, 'not_found', 'Project not found');
            }
            json_response(200, $project);
        }

        // Every authenticated user can see the project list (it's just a grouping,
        // not a permission boundary) — task-level access rules are unchanged.
        $stmt = $pdo->query(
            'SELECT p.*, COUNT(t.id) AS task_count
             FROM projects p LEFT JOIN tasks t ON t.project_id = p.id
             GROUP BY p.id ORDER BY p.created_at DESC'
        );
        json_response(200, $stmt->fetchAll());
        break;

    case 'POST':
        require_role($user, ['admin']);
        $body = get_json_body();
        $name = trim($body['name'] ?? '');

        if ($name === '') {
            error_response(422, 'validation_failed', 'One or more fields are invalid', ['name' => 'is required']);
        }

        $stmt = $pdo->prepare('INSERT INTO projects (name, description, created_by) VALUES (?, ?, ?)');
        $stmt->execute([$name, $body['description'] ?? null, $user['id']]);

        json_response(201, [
            'id' => (int) $pdo->lastInsertId(),
            'name' => $name,
            'description' => $body['description'] ?? null,
            'created_by' => $user['id'],
        ]);
        break;

    default:
        error_response(405, 'method_not_allowed', 'Method not allowed');
}

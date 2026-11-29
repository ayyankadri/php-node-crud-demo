<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
require_role($user, ['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(405, ['error' => 'Method not allowed']);
}

$pdo = get_db();

// Task counts per user (admin-only dashboard query)
$stmt = $pdo->query(
    'SELECT u.id, u.name, u.email,
            COUNT(t.id) AS task_count,
            SUM(t.status = "done") AS done_count,
            SUM(t.status = "todo") AS todo_count,
            SUM(t.status = "in-progress") AS in_progress_count
     FROM users u
     LEFT JOIN tasks t ON t.user_id = u.id
     GROUP BY u.id, u.name, u.email
     ORDER BY task_count DESC'
);

json_response(200, $stmt->fetchAll());

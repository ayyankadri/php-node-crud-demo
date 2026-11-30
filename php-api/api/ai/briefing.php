<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_once __DIR__ . '/../../includes/ai_briefing.php';

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    error_response(405, 'method_not_allowed', 'Method not allowed');
}

$pdo = get_db();

$scopeToSelf = $user['role'] !== 'admin';
$params = [];
$where = '';
if ($scopeToSelf) {
    $where = 'WHERE user_id = ?';
    $params[] = $user['id'];
}

$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'todo') AS todo,
        SUM(status = 'in-progress') AS in_progress,
        SUM(status = 'done') AS done,
        SUM(status != 'done' AND due_date IS NOT NULL AND due_date < CURDATE()) AS overdue,
        SUM(status != 'done' AND due_date = CURDATE()) AS due_today
     FROM tasks {$where}"
);
$stmt->execute($params);
$row = $stmt->fetch();

$stats = [
    'scope' => $scopeToSelf ? 'self' : 'all_users',
    'total' => (int) $row['total'],
    'todo' => (int) $row['todo'],
    'in_progress' => (int) $row['in_progress'],
    'done' => (int) $row['done'],
    'overdue' => (int) $row['overdue'],
    'due_today' => (int) $row['due_today'],
];

$briefing = ai_generate_briefing($stats);

json_response(200, [
    'stats' => $stats,
    'briefing' => $briefing['text'],
    'source' => $briefing['source'],
]);

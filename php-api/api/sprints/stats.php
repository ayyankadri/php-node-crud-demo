<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(405, ['error' => 'Method not allowed']);
}

// Resolve which sprint to report on: ?sprint_id=, else the sprint whose date
// range covers today ("the active sprint"), else the most recently started one.
$sprintId = isset($_GET['sprint_id']) ? (int) $_GET['sprint_id'] : null;

if ($sprintId) {
    $stmt = $pdo->prepare('SELECT * FROM sprints WHERE id = ? LIMIT 1');
    $stmt->execute([$sprintId]);
} else {
    $stmt = $pdo->query(
        'SELECT * FROM sprints WHERE CURDATE() BETWEEN start_date AND end_date
         ORDER BY start_date DESC LIMIT 1'
    );
}
$sprint = $stmt->fetch();

if (!$sprint && !$sprintId) {
    // No sprint covers today — fall back to the most recent one
    $stmt = $pdo->query('SELECT * FROM sprints ORDER BY start_date DESC LIMIT 1');
    $sprint = $stmt->fetch();
}

if (!$sprint) {
    json_response(404, ['error' => 'No sprint found']);
}

function rollup(array $counts): array
{
    $total = (int) $counts['total'];
    $done = (int) $counts['done'];
    return [
        'total' => $total,
        'todo' => (int) $counts['todo'],
        'in_progress' => (int) $counts['in_progress'],
        'done' => $done,
        'completion_pct' => $total > 0 ? round(($done / $total) * 100, 1) : 0,
    ];
}

if ($user['role'] === 'admin') {
    // Sprint-wide rollup across every user
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total,
                SUM(status = "todo") AS todo,
                SUM(status = "in-progress") AS in_progress,
                SUM(status = "done") AS done
         FROM tasks WHERE sprint_id = ?'
    );
    $stmt->execute([$sprint['id']]);
    $overall = rollup($stmt->fetch());

    // Per-user breakdown within this sprint
    $stmt = $pdo->prepare(
        'SELECT u.id, u.name,
                COUNT(t.id) AS total,
                SUM(t.status = "todo") AS todo,
                SUM(t.status = "in-progress") AS in_progress,
                SUM(t.status = "done") AS done
         FROM users u
         LEFT JOIN tasks t ON t.user_id = u.id AND t.sprint_id = ?
         GROUP BY u.id, u.name
         ORDER BY total DESC'
    );
    $stmt->execute([$sprint['id']]);
    $perUser = array_map(
        fn($row) => array_merge(['id' => (int) $row['id'], 'name' => $row['name']], rollup($row)),
        $stmt->fetchAll()
    );

    json_response(200, [
        'scope' => 'admin',
        'sprint' => $sprint,
        'overall' => $overall,
        'by_user' => $perUser,
    ]);
} else {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total,
                SUM(status = "todo") AS todo,
                SUM(status = "in-progress") AS in_progress,
                SUM(status = "done") AS done
         FROM tasks WHERE sprint_id = ? AND user_id = ?'
    );
    $stmt->execute([$sprint['id'], $user['id']]);
    $mine = rollup($stmt->fetch());

    json_response(200, [
        'scope' => 'user',
        'sprint' => $sprint,
        'mine' => $mine,
    ]);
}

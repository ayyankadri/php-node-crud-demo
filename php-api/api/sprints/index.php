<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query('SELECT * FROM sprints ORDER BY start_date DESC');
        json_response(200, $stmt->fetchAll());
        break;

    case 'POST':
        require_role($user, ['admin']);
        $body = get_json_body();
        $name = trim($body['name'] ?? '');
        $start = $body['start_date'] ?? null;
        $end = $body['end_date'] ?? null;

        if ($name === '' || !$start || !$end) {
            json_response(400, ['error' => 'name, start_date and end_date are required']);
        }

        $stmt = $pdo->prepare('INSERT INTO sprints (name, start_date, end_date) VALUES (?, ?, ?)');
        $stmt->execute([$name, $start, $end]);

        json_response(201, ['id' => (int) $pdo->lastInsertId(), 'name' => $name, 'start_date' => $start, 'end_date' => $end]);
        break;

    default:
        json_response(405, ['error' => 'Method not allowed']);
}

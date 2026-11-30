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
        $stmt = $pdo->query('SELECT * FROM tags ORDER BY name');
        json_response(200, $stmt->fetchAll());
        break;

    case 'POST':
        // Tags are lightweight shared labels, not a permission boundary — any
        // authenticated user can create one (find-or-create on the unique name).
        $body = get_json_body();
        $name = trim(mb_strtolower($body['name'] ?? ''));

        if ($name === '') {
            error_response(422, 'validation_failed', 'One or more fields are invalid', ['name' => 'is required']);
        }
        if (mb_strlen($name) > 50) {
            error_response(422, 'validation_failed', 'One or more fields are invalid', ['name' => 'must be 50 characters or fewer']);
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO tags (name) VALUES (?)');
            $stmt->execute([$name]);
            json_response(201, ['id' => (int) $pdo->lastInsertId(), 'name' => $name]);
        } catch (PDOException $e) {
            // Already exists — return the existing tag instead of erroring,
            // since the caller just wants "a tag with this name to exist".
            $stmt = $pdo->prepare('SELECT * FROM tags WHERE name = ?');
            $stmt->execute([$name]);
            $existing = $stmt->fetch();
            if ($existing) {
                json_response(200, $existing);
            }
            throw $e;
        }
        break;

    default:
        error_response(405, 'method_not_allowed', 'Method not allowed');
}

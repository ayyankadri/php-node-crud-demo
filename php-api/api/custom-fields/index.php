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
        $stmt = $pdo->query('SELECT * FROM custom_field_definitions ORDER BY id');
        $fields = $stmt->fetchAll();
        foreach ($fields as &$f) {
            $f['options'] = $f['options'] ? json_decode($f['options'], true) : null;
        }
        unset($f);
        json_response(200, $fields);
        break;

    case 'POST':
        // Defining what custom fields exist is a schema-level change (like
        // creating a project), so it's admin-only — unlike tags, which anyone
        // can add freely.
        require_role($user, ['admin']);
        $body = get_json_body();
        $name = trim($body['name'] ?? '');
        $type = $body['type'] ?? 'text';
        $options = $body['options'] ?? null;

        $fieldErrors = [];
        if ($name === '') {
            $fieldErrors['name'] = 'is required';
        }
        if (!in_array($type, ['text', 'number', 'date', 'select'], true)) {
            $fieldErrors['type'] = 'must be one of: text, number, date, select';
        }
        if ($type === 'select' && (!is_array($options) || count($options) < 1)) {
            $fieldErrors['options'] = 'is required for a select field (a non-empty array of choices)';
        }
        if (!empty($fieldErrors)) {
            error_response(422, 'validation_failed', 'One or more fields are invalid', $fieldErrors);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO custom_field_definitions (name, type, options, created_by) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $type,
                $type === 'select' ? json_encode(array_values($options)) : null,
                $user['id'],
            ]);
        } catch (PDOException $e) {
            error_response(409, 'conflict', 'A custom field with that name already exists');
        }

        json_response(201, [
            'id' => (int) $pdo->lastInsertId(),
            'name' => $name,
            'type' => $type,
            'options' => $type === 'select' ? array_values($options) : null,
        ]);
        break;

    default:
        error_response(405, 'method_not_allowed', 'Method not allowed');
}

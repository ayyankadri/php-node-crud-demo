<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_response(405, 'method_not_allowed', 'Method not allowed');
}

$body = get_json_body();
$name = trim($body['name'] ?? '');
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

$fieldErrors = [];
if ($name === '') {
    $fieldErrors['name'] = 'is required';
}
if ($email === '') {
    $fieldErrors['email'] = 'is required';
}
if ($password === '') {
    $fieldErrors['password'] = 'is required';
} elseif (strlen($password) < 8) {
    $fieldErrors['password'] = 'must be at least 8 characters';
}
if (!empty($fieldErrors)) {
    error_response(422, 'validation_failed', 'One or more fields are invalid', $fieldErrors);
}

$pdo = get_db();

try {
    // New registrations are always plain "user" accounts; admin accounts are seeded/managed directly in the DB.
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), 'user']);

    json_response(201, ['id' => (int) $pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'user']);
} catch (PDOException $e) {
    error_response(409, 'conflict', 'Email already registered');
}

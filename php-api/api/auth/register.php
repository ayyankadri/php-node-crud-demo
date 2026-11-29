<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, ['error' => 'Method not allowed']);
}

$body = get_json_body();
$name = trim($body['name'] ?? '');
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

if ($name === '' || $email === '' || $password === '') {
    json_response(400, ['error' => 'name, email and password are required']);
}

if (strlen($password) < 8) {
    json_response(400, ['error' => 'password must be at least 8 characters']);
}

$pdo = get_db();

try {
    // New registrations are always plain "user" accounts; admin accounts are seeded/managed directly in the DB.
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), 'user']);

    json_response(201, ['id' => (int) $pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'user']);
} catch (PDOException $e) {
    json_response(409, ['error' => 'Email already registered']);
}

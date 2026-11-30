<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_once __DIR__ . '/../../includes/jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_response(405, 'method_not_allowed', 'Method not allowed');
}

$body = get_json_body();
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

if ($email === '' || $password === '') {
    error_response(422, 'validation_failed', 'email and password are required', [
        'email' => $email === '' ? 'is required' : null,
        'password' => $password === '' ? 'is required' : null,
    ]);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    error_response(401, 'invalid_credentials', 'Invalid email or password');
}

$config = require __DIR__ . '/../../config/config.php';
$token = jwt_encode(
    ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']],
    $config['jwt']['secret'],
    $config['jwt']['ttl']
);

json_response(200, [
    'token' => $token,
    'expires_in' => $config['jwt']['ttl'],
    'user' => ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']],
]);

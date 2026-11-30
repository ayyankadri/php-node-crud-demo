<?php
require_once __DIR__ . '/jwt.php';

function json_response($status, $data): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Consistent error envelope: {"error": {"code", "message", "fields"}}.
 * `code` is a short machine-readable slug; `fields` is optional (validation errors).
 */
function error_response(int $status, string $code, string $message, ?array $fields = null): void
{
    $error = ['code' => $code, 'message' => $message];
    if ($fields !== null) {
        $error['fields'] = $fields;
    }
    json_response($status, ['error' => $error]);
}

function get_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (preg_match('/Bearer\s+(\S+)/', $header, $matches)) {
        return $matches[1];
    }
    return null;
}

/**
 * Validates the JWT and returns the decoded user payload (id, name, email, role),
 * or sends a 401 response and exits if missing/invalid.
 */
function require_auth(): array
{
    $config = require __DIR__ . '/../config/config.php';
    $token = get_bearer_token();

    if (!$token) {
        error_response(401, 'unauthenticated', 'Missing authorization token');
    }

    $payload = jwt_decode($token, $config['jwt']['secret']);
    if (!$payload) {
        error_response(401, 'unauthenticated', 'Invalid or expired token');
    }

    return $payload;
}

/**
 * Sends a 403 and exits unless the authenticated user's role is in $roles.
 */
function require_role(array $user, array $roles): void
{
    if (!in_array($user['role'], $roles, true)) {
        error_response(403, 'forbidden', 'Insufficient permissions');
    }
}

function get_json_body(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

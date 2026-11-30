<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_once __DIR__ . '/../../includes/ai_draft.php';

// Requires auth like every other task endpoint, but creates nothing — it
// only returns a draft for the caller to review, edit, and submit through
// the normal POST /api/tasks/index.php create endpoint.
$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_response(405, 'method_not_allowed', 'Method not allowed');
}

$body = get_json_body();
$text = trim($body['text'] ?? '');

if ($text === '') {
    error_response(422, 'validation_failed', 'One or more fields are invalid', ['text' => 'is required']);
}
if (mb_strlen($text) > 500) {
    error_response(422, 'validation_failed', 'One or more fields are invalid', ['text' => 'must be 500 characters or fewer']);
}

json_response(200, ai_draft_task($text));

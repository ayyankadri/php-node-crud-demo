<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_once __DIR__ . '/../../includes/ai_suggest.php';

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, ['error' => 'Method not allowed']);
}

$body = get_json_body();
$title = trim($body['title'] ?? '');
$description = trim($body['description'] ?? '');

if ($title === '') {
    json_response(400, ['error' => 'title is required']);
}

json_response(200, ai_suggest_task($title, $description));

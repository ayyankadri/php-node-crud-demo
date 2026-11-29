<?php
require_once __DIR__ . '/../../includes/cors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth_middleware.php';

$user = require_auth();
json_response(200, $user);

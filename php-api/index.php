<?php
header('Content-Type: application/json');
echo json_encode([
    'name' => 'Task Manager API',
    'status' => 'ok',
    'endpoints' => [
        'POST /api/auth/register.php',
        'POST /api/auth/login.php',
        'GET  /api/auth/me.php',
        'GET  /api/tasks/index.php?status=&page=&limit=',
        'POST /api/tasks/index.php',
        'PUT  /api/tasks/index.php?id=',
        'DELETE /api/tasks/index.php?id=',
        'GET  /api/tasks/stats.php (admin only)',
    ],
]);

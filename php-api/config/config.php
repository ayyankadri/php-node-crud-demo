<?php
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'mysql',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'taskmanager',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASSWORD') ?: 'root',
    ],
    'jwt' => [
        'secret' => getenv('JWT_SECRET') ?: 'change_this_secret_in_production',
        'ttl' => 7200, // seconds
    ],
];

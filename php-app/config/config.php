<?php
// Central configuration, reads from environment variables (set via Docker / .env)
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'mysql',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'crud_demo',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASSWORD') ?: 'root',
    ],
    'node_api' => [
        // Base URL the PHP container uses to reach the Node.js API container
        'base_url' => getenv('NODE_API_URL') ?: 'http://node-api:4000',
        'service_key' => getenv('SERVICE_API_KEY') ?: 'change_this_service_key_in_production',
    ],
];

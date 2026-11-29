<?php
/**
 * Thin HTTP client the PHP app uses to talk to the Node.js REST API.
 * All employee CRUD operations are proxied through this client, which
 * is the part that proves the PHP <-> Node.js integration.
 */

function node_request(string $method, string $path, ?array $body = null): array
{
    $config = require __DIR__ . '/../config/config.php';
    $url = rtrim($config['node_api']['base_url'], '/') . $path;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $headers = [
        'Content-Type: application/json',
        'X-Service-Key: ' . $config['node_api']['service_key'],
    ];

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['ok' => false, 'status' => 0, 'error' => $error, 'data' => null];
    }

    $decoded = json_decode($response, true);
    return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'error' => null, 'data' => $decoded];
}

function node_list_employees(): array
{
    return node_request('GET', '/api/employees');
}

function node_get_employee(int $id): array
{
    return node_request('GET', "/api/employees/{$id}");
}

function node_create_employee(array $employee): array
{
    return node_request('POST', '/api/employees', $employee);
}

function node_update_employee(int $id, array $employee): array
{
    return node_request('PUT', "/api/employees/{$id}", $employee);
}

function node_delete_employee(int $id): array
{
    return node_request('DELETE', "/api/employees/{$id}");
}

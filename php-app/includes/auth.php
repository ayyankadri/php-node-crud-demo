<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: /login.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();
    $user = current_user();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo "403 - You don't have permission to access this page.";
        exit;
    }
}

function login_user(array $user): void
{
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function role_badge(string $role): string
{
    $map = [
        'superadmin' => 'badge-superadmin',
        'admin' => 'badge-admin',
        'user' => 'badge-user',
    ];
    $class = $map[$role] ?? 'badge-user';
    return '<span class="badge ' . $class . '">' . htmlspecialchars(ucfirst($role)) . '</span>';
}

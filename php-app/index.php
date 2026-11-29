<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/node_client.php';

require_login();
$user = current_user();
$pdo = get_db();

$userCount = $pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];

// Employee data and count are fetched live from the Node.js API,
// proving the PHP frontend/backend is integrated with the Node service.
$nodeResponse = node_list_employees();
$employees = $nodeResponse['ok'] ? $nodeResponse['data'] : [];
$employeeCount = is_array($employees) ? count($employees) : 0;

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Welcome, <?= htmlspecialchars($user['name']) ?> <?= role_badge($user['role']) ?></h1>

<?php if (!$nodeResponse['ok']): ?>
    <div class="alert alert-error">
        Could not reach the Node.js API (<?= htmlspecialchars($nodeResponse['error'] ?? 'unknown error') ?>).
        Employee data is served from <code>node-api</code>; make sure that container is running.
    </div>
<?php else: ?>
    <div class="alert alert-success">Connected to Node.js API at runtime for employee data.</div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat">
        <div class="value"><?= (int) $userCount ?></div>
        <div class="label">Total Users (MySQL via PHP)</div>
    </div>
    <div class="stat">
        <div class="value"><?= (int) $employeeCount ?></div>
        <div class="label">Total Employees (via Node.js API)</div>
    </div>
    <div class="stat">
        <div class="value"><?= role_badge($user['role']) ?></div>
        <div class="label">Your Role</div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <h3>Access overview</h3>
    <ul>
        <li><strong>Super Admin</strong>: manage users (create/edit/delete), full employee CRUD, delete employees.</li>
        <li><strong>Admin</strong>: manage employees (create/edit), view users, cannot delete employees or manage other admins.</li>
        <li><strong>User</strong>: read-only access to the employees list.</li>
    </ul>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/node_client.php';

require_login();
$user = current_user();
$canEdit = in_array($user['role'], ['admin', 'superadmin'], true);
$canDelete = $user['role'] === 'superadmin';

$message = null;
$error = null;

// All employee data flows through the Node.js REST API (see includes/node_client.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    $action = $_POST['action'] ?? '';

    $payload = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'department' => trim($_POST['department'] ?? ''),
        'salary' => (float) ($_POST['salary'] ?? 0),
    ];

    if ($action === 'create') {
        $payload['created_by'] = $user['id'];
        $result = node_create_employee($payload);
        $message = $result['ok'] ? 'Employee created.' : null;
        $error = $result['ok'] ? null : 'Failed to create employee via Node API.';
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $result = node_update_employee((int) $_POST['id'], $payload);
        $message = $result['ok'] ? 'Employee updated.' : null;
        $error = $result['ok'] ? null : 'Failed to update employee via Node API.';
    } elseif ($action === 'delete' && isset($_POST['id']) && $canDelete) {
        $result = node_delete_employee((int) $_POST['id']);
        $message = $result['ok'] ? 'Employee deleted.' : null;
        $error = $result['ok'] ? null : 'Failed to delete employee via Node API.';
    }
}

$listResponse = node_list_employees();
$employees = $listResponse['ok'] && is_array($listResponse['data']) ? $listResponse['data'] : [];

$editing = null;
if ($canEdit && isset($_GET['edit'])) {
    $editResponse = node_get_employee((int) $_GET['edit']);
    if ($editResponse['ok']) {
        $editing = $editResponse['data'];
    }
}

$pageTitle = 'Employees';
require __DIR__ . '/includes/header.php';
?>
<h1>Employees</h1>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if (!$listResponse['ok']): ?>
    <div class="alert alert-error">Could not load employees from the Node.js API.</div>
<?php endif; ?>

<?php if ($canEdit): ?>
<div class="card">
    <h3><?= $editing ? 'Edit employee' : 'Add employee' ?></h3>
    <form method="post">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>
        <label>Name</label>
        <input name="name" value="<?= htmlspecialchars($editing['name'] ?? '') ?>" required>
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($editing['email'] ?? '') ?>" required>
        <label>Position</label>
        <input name="position" value="<?= htmlspecialchars($editing['position'] ?? '') ?>">
        <label>Department</label>
        <input name="department" value="<?= htmlspecialchars($editing['department'] ?? '') ?>">
        <label>Salary</label>
        <input type="number" step="0.01" name="salary" value="<?= htmlspecialchars($editing['salary'] ?? '0') ?>">
        <button class="btn" type="submit"><?= $editing ? 'Update' : 'Create' ?></button>
        <?php if ($editing): ?>
            <a class="btn btn-secondary" href="/employees.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Name</th><th>Email</th><th>Position</th><th>Department</th><th>Salary</th>
                <?php if ($canEdit): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($employees as $emp): ?>
            <tr>
                <td><?= htmlspecialchars($emp['name']) ?></td>
                <td><?= htmlspecialchars($emp['email']) ?></td>
                <td><?= htmlspecialchars($emp['position'] ?? '') ?></td>
                <td><?= htmlspecialchars($emp['department'] ?? '') ?></td>
                <td>$<?= number_format((float) $emp['salary'], 2) ?></td>
                <?php if ($canEdit): ?>
                <td>
                    <a href="/employees.php?edit=<?= (int) $emp['id'] ?>">Edit</a>
                    <?php if ($canDelete): ?>
                        &nbsp;|&nbsp;
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this employee?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $emp['id'] ?>">
                            <button type="submit" style="background:none;border:none;color:#dc2626;cursor:pointer;padding:0;">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($employees)): ?>
            <tr><td colspan="6">No employees found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

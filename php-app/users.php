<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['admin', 'superadmin']);
$user = current_user();
$isSuperAdmin = $user['role'] === 'superadmin';
$pdo = get_db();

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';

        // Only a superadmin may create another admin/superadmin account
        if (!$isSuperAdmin) {
            $role = 'user';
        }
        if (!in_array($role, ['superadmin', 'admin', 'user'], true)) {
            $role = 'user';
        }

        if ($name === '' || $email === '' || $password === '') {
            $error = 'Name, email and password are required.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), $role]);
                $message = 'User created.';
            } catch (PDOException $e) {
                $error = 'Could not create user (email may already exist).';
            }
        }
    } elseif ($action === 'delete' && $isSuperAdmin && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        if ($id !== (int) $user['id']) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $message = 'User deleted.';
        } else {
            $error = 'You cannot delete your own account.';
        }
    }
}

$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY id')->fetchAll();

$pageTitle = 'Users';
require __DIR__ . '/includes/header.php';
?>
<h1>Users</h1>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card">
    <h3>Add user</h3>
    <form method="post">
        <input type="hidden" name="action" value="create">
        <label>Name</label>
        <input name="name" required>
        <label>Email</label>
        <input type="email" name="email" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <?php if ($isSuperAdmin): ?>
            <label>Role</label>
            <select name="role">
                <option value="user">User</option>
                <option value="admin">Admin</option>
                <option value="superadmin">Super Admin</option>
            </select>
        <?php endif; ?>
        <button class="btn" type="submit">Create user</button>
    </form>
</div>

<div class="card">
    <table>
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><?php if ($isSuperAdmin): ?><th>Actions</th><?php endif; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= role_badge($u['role']) ?></td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
                <?php if ($isSuperAdmin): ?>
                <td>
                    <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" style="background:none;border:none;color:#dc2626;cursor:pointer;padding:0;">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

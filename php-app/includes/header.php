<?php $user = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'PHP + Node CRUD Demo') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div>
        <a href="/index.php"><strong>CRUD Demo</strong></a>
        <?php if ($user): ?>
            <a href="/employees.php">Employees</a>
            <?php if (in_array($user['role'], ['admin', 'superadmin'], true)): ?>
                <a href="/users.php">Users</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div>
        <?php if ($user): ?>
            <?= role_badge($user['role']) ?>
            <span style="margin: 0 10px;"><?= htmlspecialchars($user['name']) ?></span>
            <a href="/logout.php">Logout</a>
        <?php else: ?>
            <a href="/login.php">Login</a>
        <?php endif; ?>
    </div>
</nav>
<div class="container">

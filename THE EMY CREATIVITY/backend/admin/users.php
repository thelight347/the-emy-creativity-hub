<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireAdmin();

$stmt = $pdo->query("SELECT id, user_code, full_name, email, is_active FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<h2>Users</h2>

<table border="1">
    <tr>
        <th>Code</th>
        <th>Name</th>
        <th>Email</th>
        <th>Status</th>
    </tr>
    <?php foreach ($users as $u): ?>
    <tr>
        <td><?= $u['user_code'] ?></td>
        <td><?= $u['full_name'] ?></td>
        <td><?= $u['email'] ?></td>
        <td><?= $u['is_active'] ? 'Active' : 'Disabled' ?></td>
    </tr>
    <?php endforeach; ?>
</table>

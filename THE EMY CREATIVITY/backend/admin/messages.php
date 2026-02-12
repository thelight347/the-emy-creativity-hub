<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireAdmin();

$messages = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
?>

<h2>Messages</h2>

<table border="1">
    <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Subject</th>
        <th>Message</th>
        <th>Date</th>
    </tr>
    <?php foreach ($messages as $m): ?>
    <tr>
        <td><?= $m['full_name'] ?></td>
        <td><?= $m['email'] ?></td>
        <td><?= $m['subject'] ?></td>
        <td><?= $m['message'] ?></td>
        <td><?= $m['created_at'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>

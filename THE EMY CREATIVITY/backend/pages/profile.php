<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireLogin();

$stmt = $pdo->prepare("SELECT user_code, full_name, email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<h2>My Profile</h2>

<p><strong>User Code:</strong> <?= $user['user_code'] ?></p>
<p><strong>Name:</strong> <?= $user['full_name'] ?></p>
<p><strong>Email:</strong> <?= $user['email'] ?></p>

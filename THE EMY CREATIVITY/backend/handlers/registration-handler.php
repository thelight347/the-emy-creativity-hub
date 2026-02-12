<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
require_once '../includes/id-generator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$full_name = trim($_POST['full_name']);
$email     = trim($_POST['email']);
$password  = $_POST['password'];

if (!$full_name || !$email || !$password) {
    $_SESSION['error'] = 'All fields are required';
    header('Location: ../register.php');
    exit;
}

// Check email uniqueness
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->fetch()) {
    $_SESSION['error'] = 'Email already exists';
    header('Location: ../register.php');
    exit;
}

$user_code = generateId('USR');
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (user_code, full_name, email, password, is_admin, is_active)
    VALUES (?, ?, ?, ?, 0, 1)
");

$stmt->execute([
    $user_code,
    $full_name,
    $email,
    $password_hash
]);

$_SESSION['user_id'] = $pdo->lastInsertId();
header('Location: ../pages/profile.php');
exit;

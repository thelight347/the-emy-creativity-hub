<?php
require_once 'includes/db.php';
require_once 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pages/contact.php');
    exit;
}

$full_name = trim($_POST['full_name']);
$email     = trim($_POST['email']);
$subject   = trim($_POST['subject']);
$message   = trim($_POST['message']);

if (!$full_name || !$email || !$subject || !$message) {
    header('Location: pages/contact.php');
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO messages (full_name, email, subject, message)
    VALUES (?, ?, ?, ?)
");

$stmt->execute([$full_name, $email, $subject, $message]);

header('Location: pages/contact.php');
exit;

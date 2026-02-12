<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
require_once '../includes/id-generator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/checkout.php');
    exit;
}

$order_reference = $_POST['order_reference'];
$payment_method  = $_POST['payment_method'] ?? 'unknown';

// Fetch order
$stmt = $pdo->prepare("
    SELECT id, total_amount 
    FROM orders 
    WHERE order_reference = ?
");
$stmt->execute([$order_reference]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error'] = 'Invalid order reference';
    header('Location: ../pages/checkout.php');
    exit;
}

$payment_reference = generateId('PAY');

// Save payment
$stmt = $pdo->prepare("
    INSERT INTO payments (payment_reference, order_id, amount, payment_method)
    VALUES (?, ?, ?, ?)
");

$stmt->execute([
    $payment_reference,
    $order['id'],
    $order['total_amount'],
    $payment_method
]);

// Update order status
$pdo->prepare("
    UPDATE orders 
    SET payment_status = 'paid', status = 'processing'
    WHERE id = ?
")->execute([$order['id']]);

$_SESSION['payment_reference'] = $payment_reference;
header('Location: ../pages/order-history.php');
exit;

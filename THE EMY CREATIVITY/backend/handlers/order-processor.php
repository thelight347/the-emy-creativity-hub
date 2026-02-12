<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
require_once '../includes/id-generator.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart    = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header('Location: ../pages/cart.php');
    exit;
}

$order_reference = generateId('ORD');
$total_amount = 0;

// Calculate total
foreach ($cart as $item) {
    $total_amount += $item['price'] * $item['quantity'];
}

// Create order
$stmt = $pdo->prepare("
    INSERT INTO orders (order_reference, user_id, total_amount, status, payment_status)
    VALUES (?, ?, ?, 'pending', 'unpaid')
");

$stmt->execute([
    $order_reference,
    $user_id,
    $total_amount
]);

$order_id = $pdo->lastInsertId();

// Insert order items
$itemStmt = $pdo->prepare("
    INSERT INTO order_items (order_id, product_id, quantity, price)
    VALUES (?, ?, ?, ?)
");

foreach ($cart as $item) {
    $itemStmt->execute([
        $order_id,
        $item['product_id'],
        $item['quantity'],
        $item['price']
    ]);
}

// Clear cart
unset($_SESSION['cart']);

$_SESSION['order_reference'] = $order_reference;
header('Location: ../pages/checkout.php');
exit;

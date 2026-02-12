<?php
// handlers/save-order.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

try {
    $pdo = getPDO();
    
    // Generate order reference
    $orderReference = generateOrderReference();
    
    // Insert into orders table
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_reference, user_id, user_code, order_sequence,
            total_amount, subtotal, tax_amount, shipping_amount,
            status, payment_method, payment_reference
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)
    ");
    
    $stmt->execute([
        $orderReference,
        $data['user_id'],
        $data['user_code'],
        $data['order_sequence'],
        $data['total'],
        $data['subtotal'],
        $data['tax'],
        $data['shipping'],
        $data['payment_method'],
        $data['payment_reference']
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Insert order items
    foreach ($data['items'] as $item) {
        $stmt = $pdo->prepare("
            INSERT INTO order_items (
                order_id, order_reference, product_id, product_code,
                product_name, quantity, unit_price, total_price
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $orderId,
            $orderReference,
            $item['id'],
            $item['code'],
            $item['name'],
            $item['quantity'],
            $item['price'],
            $item['price'] * $item['quantity']
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'order_reference' => $orderReference,
        'message' => 'Order saved to database'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

function generateOrderReference() {
    $year = date('y');
    $month = date('m');
    $day = date('d');
    $random = strtoupper(bin2hex(random_bytes(3)));
    return "ORD-{$year}{$month}{$day}-{$random}";
}
?>
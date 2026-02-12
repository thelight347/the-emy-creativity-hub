<?php

function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header("Location: $path");
    exit;
}

// Add these functions to your existing functions.php

function calculateCartTotals($cartItems) {
    $subtotal = 0;
    foreach ($cartItems as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    // Get shipping cost (you can make this dynamic)
    $shipping = 1500;
    
    // Get tax rate (default 7.5% for Nigeria)
    $taxRate = 7.5;
    $tax = $subtotal * ($taxRate / 100);
    
    $total = $subtotal + $shipping + $tax;
    
    return [
        'subtotal' => $subtotal,
        'shipping' => $shipping,
        'tax' => $tax,
        'total' => $total,
        'tax_rate' => $taxRate
    ];
}

function generateOrderNumber() {
    $prefix = 'ORD';
    $year = date('y');
    $month = date('m');
    $day = date('d');
    
    // Get next sequence from database
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO reference_counters (counter_type, prefix, current_value) 
        VALUES ('order_sequence', 'ORD', 1)
        ON DUPLICATE KEY UPDATE current_value = current_value + 1
    ");
    $stmt->execute();
    
    $stmt = $pdo->prepare("SELECT current_value FROM reference_counters WHERE counter_type = 'order_sequence'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $sequence = str_pad($result['current_value'], 6, '0', STR_PAD_LEFT);
    
    return "{$prefix}-{$year}{$month}{$day}-{$sequence}";
}

function processOrderPayment($orderId, $userId, $amount, $paymentMethod, $paymentDetails = []) {
    $pdo = getPDO();
    
    try {
        $pdo->beginTransaction();
        
        // Generate order number
        $orderNumber = generateOrderNumber();
        
        // Update order with order number
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET order_reference = ?, 
                status = 'processing',
                updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$orderNumber, $orderId, $userId]);
        
        // Create payment transaction
        $transactionRef = 'TXN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
        
        $stmt = $pdo->prepare("
            INSERT INTO payment_transactions 
            (transaction_reference, order_id, user_id, amount, payment_method, status, payment_details)
            VALUES (?, ?, ?, ?, ?, 'pending', ?)
        ");
        $stmt->execute([
            $transactionRef,
            $orderId,
            $userId,
            $amount,
            $paymentMethod,
            json_encode($paymentDetails)
        ]);
        
        $pdo->commit();
        
        return [
            'success' => true,
            'order_number' => $orderNumber,
            'transaction_ref' => $transactionRef
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}0
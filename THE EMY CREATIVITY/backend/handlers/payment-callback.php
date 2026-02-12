<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle Paystack callback
if (isset($_GET['reference'])) {
    $reference = $_GET['reference'];
    
    // Verify payment with Paystack
    $paymentVerified = verifyPaystackPayment($reference);
    
    if ($paymentVerified['status']) {
        // Update payment transaction
        $pdo = getPDO();
        $stmt = $pdo->prepare("
            UPDATE payment_transactions 
            SET status = 'success', 
                gateway_reference = ?,
                updated_at = NOW()
            WHERE transaction_reference = ?
        ");
        $stmt->execute([$reference, $reference]);
        
        // Update order status
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'processing',
                payment_status = 'paid',
                updated_at = NOW()
            WHERE id = (
                SELECT order_id FROM payment_transactions 
                WHERE transaction_reference = ?
            )
        ");
        $stmt->execute([$reference]);
        
        // Redirect to success page
        header('Location: ' . BASE_URL . '/pages/order-success.php?ref=' . $reference);
        exit;
    }
}

// If failed or no reference
header('Location: ' . BASE_URL . '/pages/order-failed.php');
exit;

function verifyPaystackPayment($reference) {
    $secretKey = getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_xxxxxxxx';
    
    $url = "https://api.paystack.co/transaction/verify/" . $reference;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $secretKey",
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    return [
        'status' => $result['data']['status'] === 'success',
        'data' => $result['data']
    ];
}
?>
<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['user_id', 'order_id', 'amount', 'payment_method'];
foreach ($required as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

try {
    $pdo = getPDO();
    
    // Generate transaction reference
    $transactionRef = generateTransactionReference();
    
    // Insert payment transaction
    $stmt = $pdo->prepare("
        INSERT INTO payment_transactions 
        (transaction_reference, order_id, user_id, amount, payment_method, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $transactionRef,
        $data['order_id'],
        $data['user_id'],
        $data['amount'],
        $data['payment_method']
    ]);
    
    // If Paystack, initialize payment
    if ($data['payment_method'] === 'paystack') {
        $paystackResponse = initializePaystackPayment($data['amount'], $transactionRef, $data['email']);
        echo json_encode([
            'success' => true,
            'transaction_ref' => $transactionRef,
            'authorization_url' => $paystackResponse['authorization_url']
        ]);
    } else {
        // For other methods, just record transaction
        echo json_encode([
            'success' => true,
            'transaction_ref' => $transactionRef,
            'message' => 'Payment recorded successfully'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

function generateTransactionReference() {
    return 'TXN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function initializePaystackPayment($amount, $reference, $email) {
    // Paystack API credentials
    $secretKey = getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_xxxxxxxx';
    
    $url = "https://api.paystack.co/transaction/initialize";
    $fields = [
        'email' => $email,
        'amount' => $amount * 100, // Paystack expects amount in kobo
        'reference' => $reference,
        'callback_url' => BASE_URL . '/handlers/payment-callback.php'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $secretKey",
        "Content-Type: application/json",
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}
?>
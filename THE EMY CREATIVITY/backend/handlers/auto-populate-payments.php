<?php
// handlers/auto-populate-payments.php
// Run this periodically (cron job) or include in admin login

require_once 'includes/config.php';
require_once 'includes/db.php';

$pdo = getPDO();

// Move payment_transactions to admin view
$stmt = $pdo->query("
    INSERT INTO admin_payments_view (
        transaction_reference, order_reference, customer_name, 
        customer_email, amount, payment_method, status, transaction_date
    )
    SELECT 
        pt.transaction_reference,
        o.order_reference,
        u.username as customer_name,
        u.email as customer_email,
        pt.amount,
        pt.payment_method,
        pt.status,
        pt.created_at as transaction_date
    FROM payment_transactions pt
    JOIN orders o ON pt.order_id = o.id
    JOIN users u ON pt.user_id = u.id
    WHERE NOT EXISTS (
        SELECT 1 FROM admin_payments_view apv 
        WHERE apv.transaction_reference = pt.transaction_reference
    )
");
?>
<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireAdmin();

$users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
?>

<h1>Admin Dashboard</h1>

<ul>
    <li>Total Users: <?= $users ?></li>
    <li>Total Orders: <?= $orders ?></li>
    <li>Total Products: <?= $products ?></li>
</ul>
<!-- In admin/dashboard.php -->
<div class="dashboard-card">
    <h3><i class="fas fa-credit-card"></i> Recent Payments</h3>
    <?php
    $stmt = $pdo->query("
        SELECT * FROM admin_payments_view 
        ORDER BY transaction_date DESC 
        LIMIT 5
    ");
    $recent_payments = $stmt->fetchAll();
    
    if (empty($recent_payments)): ?>
        <p style="color: #666; text-align: center; padding: 20px;">No payments yet</p>
    <?php else: ?>
        <table style="width: 100%;">
            <?php foreach ($recent_payments as $payment): ?>
            <tr>
                <td><?php echo substr($payment['transaction_reference'], 0, 12) . '...'; ?></td>
                <td>₦<?php echo number_format($payment['amount'], 2); ?></td>
                <td><span class="badge badge-<?php echo $payment['status']; ?>"><?php echo $payment['status']; ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <a href="payments.php" style="display: block; text-align: center; margin-top: 10px;">
            View All Payments <i class="fas fa-arrow-right"></i>
        </a>
    <?php endif; ?>
</div>
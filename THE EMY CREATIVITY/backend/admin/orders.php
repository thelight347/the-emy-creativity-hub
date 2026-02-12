<?php
// admin/orders.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if admin is logged in
checkAdminAuth();

$pdo = getPDO();

// Get all orders from database
$stmt = $pdo->query("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();

// Calculate totals for dashboard
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_order_value
    FROM orders 
    WHERE DATE(created_at) = CURDATE()
");
$stats = $stmt->fetch();
?>

<!-- In your admin HTML -->
<div class="stats">
    <div>Today's Orders: <?php echo $stats['total_orders']; ?></div>
    <div>Today's Revenue: ₦<?php echo number_format($stats['total_revenue'], 2); ?></div>
    <div>Avg Order: ₦<?php echo number_format($stats['avg_order_value'], 2); ?></div>
</div>

<table>
    <tr>
        <th>Order Ref</th>
        <th>Customer</th>
        <th>Amount</th>
        <th>Status</th>
        <th>Date</th>
    </tr>
    <?php foreach ($orders as $order): ?>
    <tr>
        <td><?php echo $order['order_reference']; ?></td>
        <td><?php echo $order['username']; ?><br><small><?php echo $order['email']; ?></small></td>
        <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
        <td><span class="status-badge <?php echo $order['status']; ?>"><?php echo $order['status']; ?></span></td>
        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireLogin();

$stmt = $pdo->prepare("
    SELECT order_reference, total_amount, status, created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>

<h2>Order History</h2>

<table border="1">
<tr>
    <th>Reference</th>
    <th>Amount</th>
    <th>Status</th>
    <th>Date</th>
</tr>

<?php foreach ($orders as $o): ?>
<tr>
    <td><?= $o['order_reference'] ?></td>
    <td>₦<?= number_format($o['total_amount'], 2) ?></td>
    <td><?= $o['status'] ?></td>
    <td><?= $o['created_at'] ?></td>
</tr>
<?php endforeach; ?>
</table>

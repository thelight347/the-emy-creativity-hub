<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireAdmin();

$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
?>

<h2>Products</h2>

<table border="1">
    <tr>
        <th>Code</th>
        <th>Name</th>
        <th>Price</th>
        <th>Status</th>
    </tr>
    <?php foreach ($products as $p): ?>
    <tr>
        <td><?= $p['product_code'] ?></td>
        <td><?= $p['name'] ?></td>
        <td><?= number_format($p['price'], 2) ?></td>
        <td><?= $p['is_active'] ? 'Active' : 'Inactive' ?></td>
    </tr>
    <?php endforeach; ?>
</table>

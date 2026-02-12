<?php
require_once '../includes/db.php';

$stmt = $pdo->query("SELECT * FROM products WHERE is_active = 1");
$products = $stmt->fetchAll();
?>

<h2>Products</h2>

<?php foreach ($products as $p): ?>
<form method="post" action="../handlers/order-processor.php">
    <h4><?= $p['name'] ?></h4>
    <p>₦<?= number_format($p['price'], 2) ?></p>

    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
    <input type="number" name="quantity" value="1" min="1">
    <button type="submit">Add to Cart</button>
</form>
<?php endforeach; ?>

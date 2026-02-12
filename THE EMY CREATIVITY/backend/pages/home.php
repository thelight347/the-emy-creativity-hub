<?php
require_once '../includes/db.php';

$products = $pdo->query("
    SELECT * FROM products 
    WHERE is_active = 1 
    ORDER BY created_at DESC
")->fetchAll();
?>

<h1>Welcome to Emy Creativity Hub</h1>

<?php foreach ($products as $p): ?>
    <div>
        <h3><?= $p['name'] ?></h3>
        <p><?= $p['description'] ?></p>
        <p>₦<?= number_format($p['price'], 2) ?></p>
        <a href="products.php?id=<?= $p['id'] ?>">View</a>
    </div>
<?php endforeach; ?>

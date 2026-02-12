<?php
require_once '../includes/session.php';

$cart = $_SESSION['cart'] ?? [];
$total = 0;
?>

<h2>Your Cart</h2>

<?php if (!$cart): ?>
<p>Cart is empty</p>
<?php else: ?>
<ul>
<?php foreach ($cart as $item): 
    $total += $item['price'] * $item['quantity'];
?>
    <li>
        <?= $item['name'] ?> (<?= $item['quantity'] ?>)
        ₦<?= number_format($item['price'], 2) ?>
    </li>
<?php endforeach; ?>
</ul>

<p><strong>Total: ₦<?= number_format($total, 2) ?></strong></p>

<a href="checkout.php">Proceed to Checkout</a>
<?php endif; ?>

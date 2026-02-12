<?php
require_once '../includes/session.php';

$order_ref = $_SESSION['order_reference'] ?? null;

if (!$order_ref) {
    header('Location: cart.php');
    exit;
}
?>

<h2>Checkout</h2>

<form method="post" action="../handlers/payment-handler.php">
    <input type="hidden" name="order_reference" value="<?= $order_ref ?>">

    <label>Payment Method</label>
    <select name="payment_method" required>
        <option value="card">Card</option>
        <option value="transfer">Bank Transfer</option>
    </select>

    <button type="submit">Confirm Payment</button>
</form>

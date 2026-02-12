<?php
require_once 'includes/session.php';

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: pages/cart.php');
    exit;
}

header('Location: handlers/order-processor.php');
exit;

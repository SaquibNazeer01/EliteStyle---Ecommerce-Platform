<?php
require_once 'includes/config.php';
require_once 'includes/cart.php';

$item_id = $_GET['item_id'] ?? null;

if ($item_id) {
    removeFromCart($item_id);
}

header("Location: cart.php");
exit();
?>
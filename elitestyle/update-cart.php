<?php
require_once 'includes/config.php';
require_once 'includes/cart.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = $_POST['item_id'] ?? null;
    $quantity = $_POST['quantity'] ?? 1;
    
    if ($item_id) {
        updateCartItem($item_id, $quantity);
    }
}

header("Location: cart.php");
exit();
?>
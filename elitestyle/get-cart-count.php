<?php
require_once 'includes/config.php';
require_once 'includes/cart.php';

header('Content-Type: application/json');

echo json_encode([
    'count' => getCartCount()
]);
?>
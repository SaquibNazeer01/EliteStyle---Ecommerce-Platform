<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/cart.php';

// Clear any previous output
ob_clean();

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    if ($product_id <= 0) {
        throw new Exception('Invalid product ID');
    }

    if ($quantity <= 0) {
        throw new Exception('Invalid quantity');
    }

    if (!addToCart($product_id, $quantity)) {
        throw new Exception('Failed to add item to cart');
    }

    echo json_encode([
        'success' => true,
        'count' => getCartCount(),
        'message' => 'Item added to cart'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'count' => getCartCount()
    ]);
}

exit();
?>
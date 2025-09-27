<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'products.php';

function getCart() {
    global $conn;
    
    if (isLoggedIn()) {
        $user_id = getUserId();
        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cart = $result->fetch_assoc();
            return $cart['cart_id'];
        } else {
            $stmt = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            return $conn->insert_id;
        }
    } else {
        if (!isset($_SESSION['cart_id'])) {
            $stmt = $conn->prepare("INSERT INTO cart (session_id) VALUES (?)");
            $session_id = session_id();
            $stmt->bind_param("s", $session_id);
            $stmt->execute();
            $_SESSION['cart_id'] = $conn->insert_id;
        }
        return $_SESSION['cart_id'];
    }
}

function addToCart($product_id, $quantity = 1) {
    global $conn;
    
    $cart_id = getCart();
    $product = getProduct($product_id);
    
    if (!$product || $product['stock_quantity'] < $quantity) {
        return false;
    }
    
    // Check if product already in cart
    $stmt = $conn->prepare("SELECT item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $cart_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $item = $result->fetch_assoc();
        $new_quantity = $item['quantity'] + $quantity;
        
        if ($product['stock_quantity'] < $new_quantity) {
            return false;
        }
        
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE item_id = ?");
        $stmt->bind_param("ii", $new_quantity, $item['item_id']);
        return $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $cart_id, $product_id, $quantity);
        return $stmt->execute();
    }
}

function getCartCount() {
    $items = getCartItems();
    $count = 0;
    foreach ($items as $item) {
        $count += $item['quantity'];
    }
    return $count;
}



// Remove item from cart
function removeFromCart($item_id) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    return $stmt->execute();
}

// Update cart item quantity
function updateCartItem($item_id, $quantity) {
    global $conn;
    
    if ($quantity <= 0) {
        return removeFromCart($item_id);
    }
    
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE item_id = ?");
    $stmt->bind_param("ii", $quantity, $item_id);
    return $stmt->execute();
}

// Get cart items
function getCartItems() {
    global $conn;
    
    $cart_id = getCart();
    
    $stmt = $conn->prepare("SELECT ci.item_id, ci.product_id, ci.quantity, p.name, p.price, p.image 
                           FROM cart_items ci 
                           JOIN products p ON ci.product_id = p.product_id 
                           WHERE ci.cart_id = ?");
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get cart total
function getCartTotal() {
    $items = getCartItems();
    $total = 0;
    
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    return $total;
}


// Clear cart
function clearCart() {
    global $conn;
    
    $cart_id = getCart();
    
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    $stmt->bind_param("i", $cart_id);
    return $stmt->execute();
}

// Transfer cart to user after login
function transferCartToUser($user_id) {
    global $conn;
    
    if (!isset($_SESSION['cart_id'])) return;
    
    $session_cart_id = $_SESSION['cart_id'];
    
    // Check if user already has a cart
    $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // User has existing cart - merge items
        $user_cart = $result->fetch_assoc();
        $user_cart_id = $user_cart['cart_id'];
        
        // Get session cart items
        $stmt = $conn->prepare("SELECT product_id, quantity FROM cart_items WHERE cart_id = ?");
        $stmt->bind_param("i", $session_cart_id);
        $stmt->execute();
        $session_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        foreach ($session_items as $item) {
            // Check if product already in user's cart
            $stmt = $conn->prepare("SELECT item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_cart_id, $item['product_id']);
            $stmt->execute();
            $existing_item = $stmt->get_result()->fetch_assoc();
            
            if ($existing_item) {
                // Update quantity
                $new_quantity = $existing_item['quantity'] + $item['quantity'];
                $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE item_id = ?");
                $stmt->bind_param("ii", $new_quantity, $existing_item['item_id']);
                $stmt->execute();
            } else {
                // Add new item
                $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->bind_param("iii", $user_cart_id, $item['product_id'], $item['quantity']);
                $stmt->execute();
            }
        }
        
        // Delete session cart
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
        $stmt->bind_param("i", $session_cart_id);
        $stmt->execute();
        
        $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ?");
        $stmt->bind_param("i", $session_cart_id);
        $stmt->execute();
    } else {
        // Assign session cart to user
        $stmt = $conn->prepare("UPDATE cart SET user_id = ?, session_id = NULL WHERE cart_id = ?");
        $stmt->bind_param("ii", $user_id, $session_cart_id);
        $stmt->execute();
    }
    
    unset($_SESSION['cart_id']);
}

// Create order from cart
function createOrder($user_id, $shipping_address, $payment_method) {
    global $conn;
    
    $cart_items = getCartItems();
    if (empty($cart_items)) return false;
    
    $total = getCartTotal();
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Create order
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, payment_method, shipping_address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("idss", $user_id, $total, $payment_method, $shipping_address);
        $stmt->execute();
        $order_id = $conn->insert_id;
        
        // Add order items
        foreach ($cart_items as $item) {
            $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
            $stmt->execute();
            
            // Update product stock
            $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?");
            $stmt->bind_param("ii", $item['quantity'], $item['product_id']);
            $stmt->execute();
        }
        
        // Clear cart
        clearCart();
        
        // Commit transaction
        $conn->commit();
        
        return $order_id;
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        return false;
    }
}

// Get user orders
function getUserOrders($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT o.*, COUNT(oi.order_item_id) as item_count 
                           FROM orders o 
                           JOIN order_items oi ON o.order_id = oi.order_id 
                           WHERE o.user_id = ? 
                           GROUP BY o.order_id 
                           ORDER BY o.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get order details
function getOrderDetails($order_id) {
    global $conn;
    
    // Get order info
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    
    if (!$order) return null;
    
    // Get order items
    $stmt = $conn->prepare("SELECT oi.*, p.name, p.image 
                           FROM order_items oi 
                           JOIN products p ON oi.product_id = p.product_id 
                           WHERE oi.order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    return [
        'order' => $order,
        'items' => $items
    ];
}
?>
<?php
require_once 'includes/header.php';
require_once 'includes/cart.php';

$cart_items = getCartItems();
$cart_total = getCartTotal();

// Handle checkout request
if (isset($_POST['checkout']) && !empty($cart_items)) {
    if (!isLoggedIn()) {
        $_SESSION['redirect'] = 'checkout.php';
        header("Location: login.php");
        exit();
    } else {
        header("Location: checkout.php");
        exit();
    }
}
?>

<section class="cart">
    <h2>Your Shopping Cart</h2>
    
    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <p>Your cart is empty.</p>
            <a href="products.php" class="cta-button">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-container">
            <div class="cart-items">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td class="product-info">
                                <img src="assets/images/products/<?= htmlspecialchars($item['image'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <div>
                                    <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    <a href="remove-from-cart.php?item_id=<?= $item['item_id'] ?>" class="remove">Remove</a>
                                </div>
                            </td>
                            <td>$<?= number_format($item['price'], 2) ?></td>
                            <td>
                                <form action="update-cart.php" method="post" class="update-form">
                                    <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                                    <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="10">
                                    <button type="submit">Update</button>
                                </form>
                            </td>
                            <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            <td>
                                <a href="remove-from-cart.php?item_id=<?= $item['item_id'] ?>" class="remove-btn">×</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>$<?= number_format($cart_total, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>Free</span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>$<?= number_format($cart_total, 2) ?></span>
                </div>
                
                <form method="post">
                    <button type="submit" name="checkout" class="checkout-btn">Proceed to Checkout</button>
                </form>
                
                <a href="products.php" class="continue-shopping">Continue Shopping</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php
require_once 'includes/footer.php';
?>
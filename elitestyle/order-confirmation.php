<?php
require_once 'includes/header.php';
require_once 'includes/cart.php';

if (!isset($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = $_GET['order_id'];
$order_details = getOrderDetails($order_id);

if (!$order_details || $order_details['order']['user_id'] != getUserId()) {
    header("Location: index.php");
    exit();
}
?>

<section class="order-confirmation">
    <div class="confirmation-message">
        <i class="fas fa-check-circle"></i>
        <h2>Thank You for Your Order!</h2>
        <p>Your order has been placed successfully.</p>
        <p>Order ID: <strong>#<?= $order_id ?></strong></p>
        <p>A confirmation email has been sent to <?= htmlspecialchars($_SESSION['email'] ?? '') ?></p>
        <div class="confirmation-actions">
            <a href="orders.php" class="view-orders-btn">View Your Orders</a>
            <a href="products.php" class="continue-shopping">Continue Shopping</a>
        </div>
    </div>
    
    <div class="order-details">
        <h3>Order Details</h3>
        <div class="details-grid">
            <div>
                <h4>Order Information</h4>
                <p><strong>Order ID:</strong> #<?= $order_id ?></p>
                <p><strong>Order Date:</strong> <?= date('F j, Y', strtotime($order_details['order']['created_at'])) ?></p>
                <p><strong>Status:</strong> <span class="status <?= $order_details['order']['status'] ?>"><?= ucfirst($order_details['order']['status']) ?></span></p>
            </div>
            <div>
                <h4>Shipping Information</h4>
                <p><?= nl2br(htmlspecialchars($order_details['order']['shipping_address'])) ?></p>
            </div>
            <div>
                <h4>Payment Method</h4>
                <p><?= ucfirst(str_replace('_', ' ', $order_details['order']['payment_method'])) ?></p>
                <p><strong>Total Paid:</strong> $<?= number_format($order_details['order']['total_amount'], 2) ?></p>
            </div>
        </div>
        
        <h3>Order Items</h3>
        <table class="order-items-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_details['items'] as $item): ?>
                <tr>
                    <td class="product-info">
                        <img src="assets/images/products/<?= htmlspecialchars($item['image'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <span><?= htmlspecialchars($item['name']) ?></span>
                    </td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Subtotal</td>
                    <td>$<?= number_format($order_details['order']['total_amount'], 2) ?></td>
                </tr>
                <tr>
                    <td colspan="3">Shipping</td>
                    <td>Free</td>
                </tr>
                <tr class="total">
                    <td colspan="3">Total</td>
                    <td>$<?= number_format($order_details['order']['total_amount'], 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>
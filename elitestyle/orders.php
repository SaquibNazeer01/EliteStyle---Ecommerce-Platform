<?php
require_once 'includes/header.php';
require_once 'includes/auth.php';
require_once 'includes/cart.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = getUserId();
$orders = getUserOrders($user_id);
?>

<section class="order-history">
    <div class="container">
        <h2>Your Order History</h2>
        
        <?php if (empty($orders)): ?>
            <div class="empty-orders">
                <i class="fas fa-box-open"></i>
                <p>You haven't placed any orders yet.</p>
                <a href="products.php" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="order-id">Order #<?= $order['order_id'] ?></span>
                            <span class="order-date"><?= date('F j, Y', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div>
                            <span class="order-status <?= $order['status'] ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                            <span class="order-total">$<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>
                    
                    <div class="order-details">
                        <a href="order-details.php?order_id=<?= $order['order_id'] ?>" class="btn btn-outline">
                            View Details
                        </a>
                        <div class="order-meta">
                            <span><i class="fas fa-box"></i> <?= $order['item_count'] ?> items</span>
                            <?php if ($order['status'] === 'shipped'): ?>
                                <span><i class="fas fa-truck"></i> Shipped</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
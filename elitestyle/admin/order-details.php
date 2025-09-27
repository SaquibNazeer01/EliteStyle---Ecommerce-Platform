<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

$orderId = (int)$_GET['id'] ?? 0;

// Get order details
$order = $conn->query("
    SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) AS customer_name, 
           u.email, u.phone 
    FROM orders o JOIN users u ON o.user_id = u.user_id 
    WHERE o.order_id = $orderId
")->fetch_assoc();

if (!$order) {
    $_SESSION['error'] = "Order not found";
    header("Location: orders.php");
    exit();
}

// Get order items
$items = $conn->query("
    SELECT oi.*, p.name AS product_name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.product_id 
    WHERE oi.order_id = $orderId
");

// Get status history
$history = $conn->query("
    SELECT ou.*, a.username AS admin_name 
    FROM order_updates ou 
    LEFT JOIN admin_users a ON ou.admin_id = a.admin_id 
    WHERE ou.order_id = $orderId 
    ORDER BY ou.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Order Details</title>
    <?php include __DIR__ . '/includes/head.php'; ?>
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>Order #<?= $order['order_id'] ?></h1>
                <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Order Information</h2>
                    <span class="status-badge badge-<?= $order['status'] ?>">
                        <?= ucfirst($order['status']) ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Order Date:</strong> <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></p>
                            <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                            <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Total Amount:</strong> $<?= number_format($order['total_amount'], 2) ?></p>
                            <p><strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?></p>
                            <p><strong>Shipping Address:</strong> <?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                        </div>
                    </div>
                    
                    <?php if (!empty($order['status_notes'])): ?>
                    <div class="mt-3 p-3 bg-light rounded">
                        <h5>Status Notes</h5>
                        <p><?= nl2br(htmlspecialchars($order['status_notes'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h2>Order Items</h2>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $items->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['product_name']) ?></td>
                                <td>$<?= number_format($item['price'], 2) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h2>Status History</h2>
                </div>
                <div class="card-body">
                    <?php if ($history->num_rows > 0): ?>
                        <?php while ($entry = $history->fetch_assoc()): ?>
                        <div class="history-item mb-3 p-3 border-left">
                            <div class="d-flex justify-content-between">
                                <strong><?= ucfirst($entry['new_status']) ?></strong>
                                <small><?= date('M j, Y g:i A', strtotime($entry['created_at'])) ?></small>
                            </div>
                            <?php if ($entry['admin_name']): ?>
                                <small>Changed by: <?= htmlspecialchars($entry['admin_name']) ?></small>
                            <?php endif; ?>
                            <?php if (!empty($entry['notes'])): ?>
                                <p class="mt-2"><?= nl2br(htmlspecialchars($entry['notes'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No status history available.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mt-4">
                <button class="btn btn-primary" 
                        onclick="showUpdateModal(<?= $order['order_id'] ?>, '<?= $order['status'] ?>')">
                    Update Status
                </button>
            </div>
        </div>
    </div>

    <!-- Same modal as in orders.php -->
    <script>
    function showUpdateModal(orderId, currentStatus) {
        // Same implementation as in orders.php
    }
    </script>
</body>
</html>
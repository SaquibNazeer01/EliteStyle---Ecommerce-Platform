<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $conn->real_escape_string($_POST['status']);
    $notes = $conn->real_escape_string($_POST['notes'] ?? '');
    
    // Get current order
    $order = $conn->query("SELECT * FROM orders WHERE order_id = $orderId")->fetch_assoc();
    if (!$order) {
        $_SESSION['error'] = "Order not found";
        header("Location: orders.php");
        exit();
    }
    
    // Validate status transition
    $validTransitions = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => []
    ];
    
    if (!in_array($newStatus, $validTransitions[$order['status']])) {
        $_SESSION['error'] = "Cannot change status from {$order['status']} to $newStatus";
        header("Location: orders.php");
        exit();
    }
    
    try {
        $conn->begin_transaction();
        
        // Update order status
        $stmt = $conn->prepare("UPDATE orders SET status = ?, status_notes = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt->bind_param("ssi", $newStatus, $notes, $orderId);
        $stmt->execute();
        
        // Record status change
        $historyStmt = $conn->prepare("INSERT INTO order_updates 
                                    (order_id, user_id, admin_id, old_status, new_status, notes) 
                                    VALUES (?, ?, ?, ?, ?, ?)");
        $historyStmt->bind_param("iiisss", 
            $orderId, 
            $order['user_id'], 
            $_SESSION['admin_id'], 
            $order['status'], 
            $newStatus, 
            $notes
        );
        $historyStmt->execute();
        
        // Create customer notification
        $statusMessages = [
            'processing' => 'is being processed',
            'shipped' => 'has been shipped',
            'delivered' => 'has been delivered',
            'cancelled' => 'was cancelled'
        ];
        
        $message = "Your order #$orderId {$statusMessages[$newStatus]}";
        if (!empty($notes)) {
            $message .= ". Note: $notes";
        }
        
        $notifStmt = $conn->prepare("INSERT INTO notifications 
                                    (user_id, order_id, type, message) 
                                    VALUES (?, ?, 'order_status', ?)");
        $notifStmt->bind_param("iis", $order['user_id'], $orderId, $message);
        $notifStmt->execute();
        
        $conn->commit();
        $_SESSION['success'] = "Order #$orderId status updated to " . ucfirst($newStatus);
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error updating order: " . $e->getMessage();
    }
    
    header("Location: orders.php");
    exit();
}

// Get orders with filters
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$query = "SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) AS customer_name 
          FROM orders o JOIN users u ON o.user_id = u.user_id";

if (in_array($statusFilter, ['pending','processing','shipped','delivered','cancelled'])) {
    $query .= " WHERE o.status = '$statusFilter'";
}

$query .= " ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset";
$orders = $conn->query($query);
$totalOrders = $conn->query("SELECT COUNT(*) FROM orders" . ($statusFilter ? " WHERE status = '$statusFilter'" : ""))->fetch_row()[0];
$totalPages = ceil($totalOrders / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Orders</title>
    <?php include '../includes/head.php'; ?>
    <style>
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-pending { background: #FFF3E0; color: #FF9800; }
        .badge-processing { background: #E3F2FD; color: #2196F3; }
        .badge-shipped { background: #E8F5E9; color: #4CAF50; }
        .badge-delivered { background: #E8F5E9; color: #2E7D32; }
        .badge-cancelled { background: #FFEBEE; color: #C62828; }
        .action-buttons .btn { margin: 0 2px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>Order Management</h1>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2>All Orders</h2>
                    <select id="status-filter" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $order['order_id'] ?></td>
                            <td><?= htmlspecialchars($order['customer_name']) ?></td>
                            <td>$<?= number_format($order['total_amount'], 2) ?></td>
                            <td>
                                <span class="status-badge badge-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                            <td class="action-buttons">
                                <button class="btn btn-sm btn-info" 
                                        onclick="showUpdateModal(<?= $order['order_id'] ?>, '<?= $order['status'] ?>')">
                                    Update Status
                                </button>
                                <a href="order-details.php?id=<?= $order['order_id'] ?>" class="btn btn-sm btn-secondary">
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>&status=<?= $statusFilter ?>" 
                           class="btn btn-sm <?= $i == $page ? 'btn-primary' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal" id="updateModal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Update Order Status</h3>
            <form method="POST" action="orders.php">
                <input type="hidden" name="order_id" id="modalOrderId">
                <div class="form-group">
                    <label>Current Status</label>
                    <input type="text" id="currentStatus" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>New Status</label>
                    <select name="status" id="newStatus" class="form-control" required>
                        <!-- Options will be populated by JavaScript -->
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Add any notes..."></textarea>
                </div>
                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
            </form>
        </div>
    </div>

    <script>
    function showUpdateModal(orderId, currentStatus) {
    console.log('Debug: Current status is', currentStatus); // Verify in browser console
    
    const modal = document.getElementById('updateModal');
    const statusSelect = document.getElementById('newStatus');
    
    // Clear previous options
    statusSelect.innerHTML = '';
    
    // Define all possible transitions with clear labels
    const statusWorkflow = {
        'pending': [
            {value: 'processing', label: 'Start Processing (Next Step)'},
            {value: 'shipped', label: 'Mark as Shipped (Skip Processing)'},
            {value: 'delivered', label: 'Mark as Delivered (Fast Track)'},
            {value: 'cancelled', label: 'Cancel Order'}
        ],
        'processing': [
            {value: 'shipped', label: 'Mark as Shipped (Next Step)'},
            {value: 'delivered', label: 'Mark as Delivered (Fast Track)'},
            {value: 'cancelled', label: 'Cancel Order'}
        ],
        'shipped': [
            {value: 'delivered', label: 'Mark as Delivered (Next Step)'},
            {value: 'cancelled', label: 'Cancel Order'}
        ],
        'delivered': [
            {value: '', label: 'Order Completed (No Further Action)', disabled: true}
        ],
        'cancelled': [
            {value: '', label: 'Order Cancelled (No Further Action)', disabled: true}
        ]
    };

    // Add options to the select element
    statusWorkflow[currentStatus].forEach(option => {
        const optElement = document.createElement('option');
        optElement.value = option.value;
        optElement.textContent = option.label;
        if (option.disabled) {
            optElement.disabled = true;
            optElement.selected = true;
        }
        statusSelect.appendChild(optElement);
    });
    
    // Set modal values
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('currentStatus').value = 
        currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1);
    
    modal.style.display = 'block';
}
    
    // Close modal
    document.querySelector('.close').addEventListener('click', () => {
        document.getElementById('updateModal').style.display = 'none';
    });
    
    // Filter orders
    document.getElementById('status-filter').addEventListener('change', function() {
        window.location.href = `orders.php?status=${this.value}`;
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', (event) => {
        const modal = document.getElementById('updateModal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
    </script>
</body>
</html>
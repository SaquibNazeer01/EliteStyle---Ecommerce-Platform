<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

// Handle return status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_return'])) {
    $returnId = (int)$_POST['return_id'];
    $status = $conn->real_escape_string($_POST['status']);
    $response = $conn->real_escape_string($_POST['response'] ?? '');
    
    if (in_array($status, ['approved', 'rejected', 'processed'])) {
        $stmt = $conn->prepare("UPDATE return_requests SET status = ?, admin_response = ? WHERE request_id = ?");
        $stmt->bind_param("ssi", $status, $response, $returnId);
        $stmt->execute();
        
        // Update order status if return is approved
        if ($status === 'approved') {
            $orderId = $conn->query("SELECT order_id FROM return_requests WHERE request_id = $returnId")->fetch_assoc()['order_id'];
            $conn->query("UPDATE orders SET status = 'returned' WHERE order_id = $orderId");
        }
    }
}

// Get all returns with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$returns = $conn->query("
    SELECT r.*, o.total_amount, CONCAT(u.first_name, ' ', u.last_name) as customer_name 
    FROM return_requests r
    JOIN orders o ON r.order_id = o.order_id
    JOIN users u ON o.user_id = u.user_id
    ORDER BY r.created_at DESC
    LIMIT $perPage OFFSET $offset
");

$totalReturns = $conn->query("SELECT COUNT(*) as count FROM return_requests")->fetch_assoc()['count'];
$totalPages = ceil($totalReturns / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Returns | EliteStyle</title>
    <?php include '../includes/head.php'; ?>
</head>
<body>
    <div class="admin-container">
        <?php include  '../includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>Return Requests</h1>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>All Return Requests</h2>
                    <div class="filters">
                        <select id="status-filter" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="processed">Processed</option>
                        </select>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Return ID</th>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($return = $returns->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $return['request_id'] ?></td>
                            <td>#<?= $return['order_id'] ?></td>
                            <td><?= htmlspecialchars($return['customer_name']) ?></td>
                            <td>$<?= number_format($return['total_amount'], 2) ?></td>
                            <td><?= htmlspecialchars($return['reason']) ?></td>
                            <td>
                                <span class="badge badge-<?= $return['status'] ?>">
                                    <?= ucfirst($return['status']) ?>
                                </span>
                            </td>
                            <td><?= date('M j, Y', strtotime($return['created_at'])) ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm" onclick="showReturnModal(<?= $return['request_id'] ?>, '<?= $return['status'] ?>')">Manage</button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                <div class="pagination mt-3">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i == $page ? 'btn-primary' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Return Management Modal -->
    <div id="returnModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Manage Return Request</h2>
            <form method="POST" id="returnForm">
                <input type="hidden" name="return_id" id="modalReturnId">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="returnStatus" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="processed">Processed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Admin Response</label>
                    <textarea name="response" id="adminResponse" class="form-control" rows="3" placeholder="Enter response to customer..."></textarea>
                </div>
                <button type="submit" name="update_return" class="btn btn-primary">Update Return</button>
            </form>
        </div>
    </div>

    <script>
    // Modal functionality
    const modal = document.getElementById('returnModal');
    const span = document.getElementsByClassName('close')[0];

    function showReturnModal(returnId, currentStatus) {
        document.getElementById('modalReturnId').value = returnId;
        document.getElementById('returnStatus').value = currentStatus;
        modal.style.display = 'block';
    }

    span.onclick = function() {
        modal.style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

    // Filter returns by status
    document.getElementById('status-filter').addEventListener('change', function() {
        const status = this.value;
        window.location.href = `?status=${status}`;
    });

    // Set the selected filter from URL
    const urlParams = new URLSearchParams(window.location.search);
    const statusParam = urlParams.get('status');
    if (statusParam) {
        document.getElementById('status-filter').value = statusParam;
    }
    </script>

    <style>
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.4);
    }

    .modal-content {
        background-color: #fefefe;
        margin: 10% auto;
        padding: 2rem;
        border-radius: 8px;
        width: 50%;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 1.5rem;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover {
        color: black;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
    }

    textarea.form-control {
        min-height: 100px;
    }
    </style>
</body>
</html>
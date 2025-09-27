<?php
require_once 'includes/header.php';
require_once 'includes/auth.php';
require_once 'includes/cart.php';

if (!isset($_GET['order_id']) || !isLoggedIn()) {
    header("Location: orders.php");
    exit();
}

$order_id = (int)$_GET['order_id'];
$order_details = getOrderDetails($order_id);

// Verify order belongs to user
if (!$order_details || $order_details['order']['user_id'] != getUserId()) {
    header("Location: orders.php");
    exit();
}

// Handle return request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_return'])) {
    $item_id = (int)$_POST['item_id'];
    $reason = trim($_POST['reason']);
    $comments = trim($_POST['comments'] ?? '');
    
    // Validate reason
    if (empty($reason)) {
        $_SESSION['error'] = "Please select a return reason";
    } else {
        // Save return request to database
        $stmt = $conn->prepare("
            INSERT INTO return_requests 
            (order_id, request_id, user_id, reason, comments, status) 
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("iiiss", $order_id, $item_id, $_SESSION['user_id'], $reason, $comments);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Return request submitted successfully";
            header("Location: order-details.php?order_id=$order_id");
            exit();
        } else {
            $_SESSION['error'] = "Error submitting return request";
        }
    }
}

// Check if items already have return requests
$return_requests = [];
if ($order_details['order']['status'] === 'delivered') {
    $stmt = $conn->prepare("
        SELECT request_id FROM return_requests 
        WHERE order_id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $return_requests[$row['item_id']] = true;
    }
}
?>

<section class="order-details">
    <div class="container">
        <a href="orders.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Orders</a>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <div class="order-summary">
            <h2>Order #<?= $order_id ?></h2>
            <div class="summary-grid">
                <div class="summary-card">
                    <h3>Order Information</h3>
                    <p><strong>Date:</strong> <?= date('F j, Y', strtotime($order_details['order']['created_at'])) ?></p>
                    <p><strong>Status:</strong> <span class="status-badge <?= $order_details['order']['status'] ?>">
                        <?= ucfirst($order_details['order']['status']) ?>
                    </span></p>
                    <p><strong>Payment Method:</strong> <?= ucwords(str_replace('_', ' ', $order_details['order']['payment_method'])) ?></p>
                </div>
                
                <div class="summary-card">
                    <h3>Shipping Information</h3>
                    <?= nl2br(htmlspecialchars($order_details['order']['shipping_address'])) ?>
                </div>
            </div>
        </div>
        
        <div class="order-items">
            <h3>Order Items</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <?php if ($order_details['order']['status'] === 'delivered'): ?>
                            <th>Action</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_details['items'] as $item): ?>
                    <tr>
                        <td class="product-info">
                            <img src="assets/images/products/<?= htmlspecialchars($item['image'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                            <div>
                                <h4><?= htmlspecialchars($item['name']) ?></h4>
                                <?php if ($order_details['order']['status'] === 'delivered'): ?>
                                    <a href="#" class="review-link">Write a Review</a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>$<?= number_format($item['price'], 2) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        <?php if ($order_details['order']['status'] === 'delivered'): ?>
                            <td>
                                <?php if (isset($return_requests[$item['product_id']])): ?>
                                    <span class="return-status">Return Requested</span>
                                <?php else: ?>
                                    <button class="return-btn" data-item="<?= $item['product_id'] ?>">Request Return</button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="<?= $order_details['order']['status'] === 'delivered' ? 4 : 3 ?>">Subtotal</td>
                        <td>$<?= number_format($order_details['order']['total_amount'], 2) ?></td>
                    </tr>
                    <tr>
                        <td colspan="<?= $order_details['order']['status'] === 'delivered' ? 4 : 3 ?>">Shipping</td>
                        <td>Free</td>
                    </tr>
                    <tr class="total">
                        <td colspan="<?= $order_details['order']['status'] === 'delivered' ? 4 : 3 ?>">Total</td>
                        <td>$<?= number_format($order_details['order']['total_amount'], 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <?php if ($order_details['order']['status'] === 'shipped'): ?>
        <div class="tracking-info">
            <h3>Tracking Information</h3>
            <div class="tracking-steps">
                <div class="step completed">
                    <span class="icon"><i class="fas fa-check"></i></span>
                    <span class="text">Order Placed</span>
                    <span class="date"><?= date('M j', strtotime($order_details['order']['created_at'])) ?></span>
                </div>
                <div class="step completed">
                    <span class="icon"><i class="fas fa-check"></i></span>
                    <span class="text">Shipped</span>
                    <span class="date"><?= date('M j', strtotime($order_details['order']['created_at']) + 86400) ?></span>
                </div>
                <div class="step">
                    <span class="icon"><i class="fas fa-truck"></i></span>
                    <span class="text">In Transit</span>
                </div>
                <div class="step">
                    <span class="icon"><i class="fas fa-home"></i></span>
                    <span class="text">Delivered</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Return Request Modal -->
<div id="returnModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Request Return</h3>
        <form id="returnForm" method="POST">
            <input type="hidden" name="item_id" id="returnItemId">
            <input type="hidden" name="request_return" value="1">
            
            <div class="form-group">
                <label for="reason">Reason for Return*</label>
                <select name="reason" id="reason" required>
                    <option value="">Select a reason</option>
                    <option value="Wrong Item">Wrong Item</option>
                    <option value="Damaged">Damaged Product</option>
                    <option value="Not as Described">Not as Described</option>
                    <option value="Changed Mind">Changed Mind</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="comments">Additional Comments</label>
                <textarea name="comments" id="comments" rows="3"></textarea>
            </div>
            
            <button type="submit" class="submit-btn">Submit Request</button>
        </form>
    </div>
</div>

<style>
    /* Return Button Styles */
    .return-btn {
        background: #f8f9fa;
        border: 1px solid #ddd;
        padding: 5px 10px;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .return-btn:hover {
        background: #e9ecef;
    }
    
    .return-status {
        color: #28a745;
        font-weight: 500;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
        background-color: #fff;
        margin: 10% auto;
        padding: 20px;
        border-radius: 5px;
        width: 100%;
        max-width: 500px;
    }
    
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }
    
    .close:hover {
        color: #000;
    }
    
    .form-group {
        margin-bottom: 15px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
    }
    
    .form-group select, 
    .form-group textarea {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .submit-btn {
        background: #007bff;
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 4px;
        cursor: pointer;
    }
    
    .submit-btn:hover {
        background: #0069d9;
    }
</style>

<script>
    // Return Request Modal
    const modal = document.getElementById('returnModal');
    const returnBtns = document.querySelectorAll('.return-btn');
    const closeBtn = document.querySelector('.close');
    const returnForm = document.getElementById('returnForm');
    const returnItemId = document.getElementById('returnItemId');
    
    returnBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            returnItemId.value = this.getAttribute('data-item');
            modal.style.display = 'block';
        });
    });
    
    closeBtn.addEventListener('click', function() {
        modal.style.display = 'none';
    });
    
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>
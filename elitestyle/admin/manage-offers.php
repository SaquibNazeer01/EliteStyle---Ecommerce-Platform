<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

$product_id = (int)$_GET['id'];
$product = $conn->query("SELECT * FROM products WHERE product_id = $product_id")->fetch_assoc();

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header("Location: products.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_offer'])) {
        $discount_type = $conn->real_escape_string($_POST['discount_type']);
        $discount_value = (float)$_POST['discount_value'];
        $start_date = $conn->real_escape_string($_POST['start_date']);
        $end_date = $conn->real_escape_string($_POST['end_date']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate dates
        if (strtotime($end_date) <= strtotime($start_date)) {
            $_SESSION['error'] = "End date must be after start date";
            header("Location: manage-offers.php?id=$product_id");
            exit();
        }
        
        $stmt = $conn->prepare("INSERT INTO offers (product_id, discount_type, discount_value, start_date, end_date, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssi", $product_id, $discount_type, $discount_value, $start_date, $end_date, $is_active);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Offer added successfully";
        } else {
            $_SESSION['error'] = "Error adding offer: " . $conn->error;
        }
        
        header("Location: manage-offers.php?id=$product_id");
        exit();
    }
}

// Get all offers for this product
$offers = $conn->query("
    SELECT * FROM offers 
    WHERE product_id = $product_id
    ORDER BY start_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Offers | EliteStyle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Use the same styles as products.php */
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --warning: #f8961e;
            --danger: #ef233c;
            --dark: #2b2d42;
            --dark-light: #8d99ae;
            --light: #edf2f4;
            --white: #ffffff;
            --gray: #e9ecef;
        }
        
        .offer-form {
            background: var(--white);
            border-radius: 0.375rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .form-row {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .form-group {
            flex: 1;
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--gray);
            border-radius: 0.375rem;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .form-check-input {
            margin-right: 0.5rem;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
        }
        
        .badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background-color: rgba(60, 179, 113, 0.1);
            color: #3cb371;
        }
        
        .badge-secondary {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>Manage Offers for: <?= htmlspecialchars($product['name']) ?></h1>
                <a href="products.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Products
                </a>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Add Offer Form -->
            <form method="POST" class="offer-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="discount_type">Discount Type</label>
                        <select class="form-control" id="discount_type" name="discount_type" required>
                            <option value="percentage">Percentage</option>
                            <option value="fixed">Fixed Amount</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="discount_value">Discount Value</label>
                        <input type="number" class="form-control" id="discount_value" name="discount_value" 
                               step="0.01" min="0" required 
                               onchange="updateExample(this.value, document.getElementById('discount_type').value)">
                        <small id="exampleText" class="text-muted">
                            Example: Will reduce price from $<?= number_format($product['price'], 2) ?> to $<?= number_format($product['price'], 2) ?>
                        </small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="datetime-local" class="form-control" id="start_date" name="start_date" required
                               min="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="datetime-local" class="form-control" id="end_date" name="end_date" required
                               min="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>">
                    </div>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                    <label for="is_active">Active Offer</label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_offer" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Offer
                    </button>
                </div>
            </form>

            <!-- Offers List -->
            <div class="card">
                <div class="card-header">
                    <h2>Current Offers</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Discount</th>
                            <th>Discounted Price</th>
                            <th>Period</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($offer = $offers->fetch_assoc()): 
                            $current_date = date('Y-m-d H:i:s');
                            $is_active = ($current_date >= $offer['start_date'] && $current_date <= $offer['end_date'] && $offer['is_active']);
                            
                            // Calculate discounted price
                            if ($offer['discount_type'] === 'percentage') {
                                $discounted_price = $product['price'] * (1 - ($offer['discount_value'] / 100));
                            } else {
                                $discounted_price = $product['price'] - $offer['discount_value'];
                            }
                            $discounted_price = max(0, $discounted_price); // Ensure price doesn't go negative
                        ?>
                        <tr>
                            <td>
                                <?= $offer['discount_type'] === 'percentage' ? 
                                    $offer['discount_value'] . '%' : 
                                    '$' . number_format($offer['discount_value'], 2) ?>
                            </td>
                            <td>
                                $<?= number_format($discounted_price, 2) ?>
                                <small class="text-muted">
                                    (Original: $<?= number_format($product['price'], 2) ?>)
                                </small>
                            </td>
                            <td>
                                <?= date('M j, Y H:i', strtotime($offer['start_date'])) ?> - 
                                <?= date('M j, Y H:i', strtotime($offer['end_date'])) ?>
                            </td>
                            <td>
                                <?php if ($is_active): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <form method="POST" action="delete-offer.php" style="display:inline;">
                                        <input type="hidden" name="offer_id" value="<?= $offer['offer_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" 
                                                onclick="return confirm('Are you sure you want to delete this offer?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    function updateExample(value, type) {
        const originalPrice = <?= $product['price'] ?>;
        let discountedPrice;
        
        if (type === 'percentage') {
            discountedPrice = originalPrice * (1 - (value / 100));
        } else {
            discountedPrice = originalPrice - value;
        }
        
        // Ensure price doesn't go negative
        discountedPrice = Math.max(0, discountedPrice).toFixed(2);
        
        document.getElementById('exampleText').textContent = 
            `Example: Will reduce price from $${originalPrice.toFixed(2)} to $${discountedPrice}`;
    }
    
    document.getElementById('discount_type').addEventListener('change', function() {
        const value = document.getElementById('discount_value').value;
        if (value) {
            updateExample(value, this.value);
        }
    });
    </script>
</body>
</html>
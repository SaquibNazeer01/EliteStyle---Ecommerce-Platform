<?php
require_once 'includes/header.php';
require_once 'includes/cart.php';

// Redirect if cart is empty
$cart_items = getCartItems();
if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}

// Redirect if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect'] = 'checkout.php';
    header("Location: login.php");
    exit();
}

$user_id = getUserId();
$user = getUserData($user_id);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = $_POST['shipping_address'] ?? $user['address'];
    $payment_method = $_POST['payment_method'] ?? 'credit_card';
    $card_name = $_POST['card_name'] ?? '';
    $card_number = $_POST['card_number'] ?? '';
    $card_expiry = $_POST['card_expiry'] ?? '';
    $card_cvv = $_POST['card_cvv'] ?? '';
    
    // Simple validation
    $errors = [];
    
    if (empty($shipping_address)) {
        $errors[] = "Shipping address is required.";
    }
    
    if ($payment_method === 'credit_card') {
        if (empty($card_name)) $errors[] = "Card name is required.";
        if (empty($card_number) || strlen($card_number) < 16) $errors[] = "Valid card number is required.";
        if (empty($card_expiry)) $errors[] = "Card expiry is required.";
        if (empty($card_cvv) || strlen($card_cvv) < 3) $errors[] = "Valid CVV is required.";
    }
    
    if (empty($errors)) {
        $order_id = createOrder($user_id, $shipping_address, $payment_method);
        
        if ($order_id) {
            header("Location: order-confirmation.php?order_id=$order_id");
            exit();
        } else {
            $error = "There was an error processing your order. Please try again.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<section class="checkout">
    <h2>Checkout</h2>
    
    <?php if (isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="checkout-steps">
        <div class="step active">1. Shipping</div>
        <div class="step">2. Payment</div>
        <div class="step">3. Confirmation</div>
    </div>
    
    <div class="checkout-grid">
        <div class="checkout-form">
            <form method="post">
                <h3>Shipping Information</h3>
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" value="<?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="shipping_address">Shipping Address</label>
                    <textarea id="shipping_address" name="shipping_address" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                
                <h3>Payment Method</h3>
                <div class="form-group payment-methods">
                    <label class="payment-method">
                        <input type="radio" name="payment_method" value="credit_card" checked>
                        <div class="payment-content">
                            <i class="fas fa-credit-card"></i>
                            <span>Credit Card</span>
                        </div>
                    </label>
                    <label class="payment-method">
                        <input type="radio" name="payment_method" value="paypal">
                        <div class="payment-content">
                            <i class="fab fa-paypal"></i>
                            <span>PayPal</span>
                        </div>
                    </label>
                    <label class="payment-method">
                        <input type="radio" name="payment_method" value="cod">
                        <div class="payment-content">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Cash on Delivery</span>
                        </div>
                    </label>
                </div>
                
                <div id="credit-card-details" class="payment-details">
                    <div class="form-group">
                        <label for="card_name">Name on Card</label>
                        <input type="text" id="card_name" name="card_name" placeholder="John Doe">
                    </div>
                    <div class="form-group">
                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="card_expiry">Expiry Date</label>
                            <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" maxlength="5">
                        </div>
                        <div class="form-group">
                            <label for="card_cvv">CVV</label>
                            <input type="text" id="card_cvv" name="card_cvv" placeholder="123" maxlength="3">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="place-order-btn">Place Order</button>
                </div>
            </form>
        </div>
        
        <div class="order-summary">
            <h3>Order Summary</h3>
            <div class="order-items">
                <?php foreach ($cart_items as $item): ?>
                <div class="order-item">
                    <div class="item-info">
                        <span class="item-name"><?= htmlspecialchars($item['name']) ?></span>
                        <span class="item-quantity">× <?= $item['quantity'] ?></span>
                    </div>
                    <span class="item-price">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="order-totals">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span>$<?= number_format(getCartTotal(), 2) ?></span>
                </div>
                <div class="total-row">
                    <span>Shipping</span>
                    <span>Free</span>
                </div>
                <div class="total-row grand-total">
                    <span>Total</span>
                    <span>$<?= number_format(getCartTotal(), 2) ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle payment details based on selected method
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const creditCardDetails = document.getElementById('credit-card-details');
    
    function togglePaymentDetails() {
        const selectedMethod = document.querySelector('input[name="payment_method"]:checked').value;
        if (selectedMethod === 'credit_card') {
            creditCardDetails.style.display = 'block';
        } else {
            creditCardDetails.style.display = 'none';
        }
    }
    
    // Initial toggle
    togglePaymentDetails();
    
    // Add event listeners
    paymentMethods.forEach(method => {
        method.addEventListener('change', togglePaymentDetails);
    });
    
    // Format card number
    const cardNumber = document.getElementById('card_number');
    if (cardNumber) {
        cardNumber.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '');
            if (value.length > 0) {
                value = value.match(new RegExp('.{1,4}', 'g')).join(' ');
            }
            e.target.value = value;
        });
    }
    
    // Format expiry date
    const cardExpiry = document.getElementById('card_expiry');
    if (cardExpiry) {
        cardExpiry.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>
<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        // Process settings update
        $stmt = $conn->prepare("UPDATE settings SET value = ? WHERE name = ?");
        
        foreach ($_POST['settings'] as $name => $value) {
            $stmt->bind_param("ss", $value, $name);
            $stmt->execute();
        }
        
        $_SESSION['success'] = "Settings updated successfully";
        header("Location: settings.php");
        exit();
    }
}

// Get current settings
$settings = $conn->query("SELECT * FROM settings")->fetch_all(MYSQLI_ASSOC);
$settingsMap = array_column($settings, 'value', 'name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | EliteStyle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Use the same CSS as dashboard.php */
        /* ... */

        .settings-form {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        .settings-group {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }

        .settings-group h3 {
            margin-bottom: 1.5rem;
            color: var(--dark);
            font-size: 1.2rem;
            font-weight: 600;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--gray);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--gray);
            border-radius: var(--border-radius);
            font-family: inherit;
            font-size: 1rem;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
        }

        .form-text {
            font-size: 0.85rem;
            color: var(--dark-light);
            margin-top: 0.25rem;
        }

        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .form-check-input {
            margin-right: 0.5rem;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>System Settings</h1>
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
            </div>

            <form method="POST" class="settings-form">
                <div class="settings-group">
                    <h3>Store Settings</h3>
                    
                    <div class="form-group">
                        <label for="store_name">Store Name</label>
                        <input type="text" class="form-control" id="store_name" name="settings[store_name]" 
                               value="<?= htmlspecialchars($settingsMap['store_name'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="store_email">Store Email</label>
                        <input type="email" class="form-control" id="store_email" name="settings[store_email]" 
                               value="<?= htmlspecialchars($settingsMap['store_email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="currency">Currency</label>
                        <select class="form-control" id="currency" name="settings[currency]">
                            <option value="USD" <?= ($settingsMap['currency'] ?? '') == 'USD' ? 'selected' : '' ?>>US Dollar ($)</option>
                            <option value="EUR" <?= ($settingsMap['currency'] ?? '') == 'EUR' ? 'selected' : '' ?>>Euro (€)</option>
                            <option value="GBP" <?= ($settingsMap['currency'] ?? '') == 'GBP' ? 'selected' : '' ?>>British Pound (£)</option>
                            <option value="INR" <?= ($settingsMap['currency'] ?? '') == 'INR' ? 'selected' : '' ?>>Indian Rupee (₹)</option>
                        </select>
                    </div>
                </div>

                <div class="settings-group">
                    <h3>Payment Settings</h3>
                    
                    <div class="form-group">
                        <label for="payment_methods">Enabled Payment Methods</label>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="paypal_enabled" name="settings[paypal_enabled]" 
                                   value="1" <?= ($settingsMap['paypal_enabled'] ?? '') == '1' ? 'checked' : '' ?>>
                            <label for="paypal_enabled">PayPal</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="stripe_enabled" name="settings[stripe_enabled]" 
                                   value="1" <?= ($settingsMap['stripe_enabled'] ?? '') == '1' ? 'checked' : '' ?>>
                            <label for="stripe_enabled">Stripe</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="cod_enabled" name="settings[cod_enabled]" 
                                   value="1" <?= ($settingsMap['cod_enabled'] ?? '') == '1' ? 'checked' : '' ?>>
                            <label for="cod_enabled">Cash on Delivery</label>
                        </div>
                    </div>
                </div>

                <div class="settings-group">
                    <h3>Shipping Settings</h3>
                    
                    <div class="form-group">
                        <label for="shipping_cost">Standard Shipping Cost</label>
                        <input type="number" class="form-control" id="shipping_cost" name="settings[shipping_cost]" 
                               value="<?= htmlspecialchars($settingsMap['shipping_cost'] ?? '') ?>" step="0.01">
                    </div>
                    
                    <div class="form-group">
                        <label for="free_shipping_threshold">Free Shipping Threshold</label>
                        <input type="number" class="form-control" id="free_shipping_threshold" name="settings[free_shipping_threshold]" 
                               value="<?= htmlspecialchars($settingsMap['free_shipping_threshold'] ?? '') ?>" step="0.01">
                        <small class="form-text">Set to 0 to disable free shipping</small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
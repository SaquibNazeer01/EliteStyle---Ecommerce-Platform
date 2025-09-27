<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['password'] ?? '');
    
    if (strlen($newPassword) >= 8) {
        // Try to use hashing if available
        if (function_exists('password_hash')) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        } else {
            $hash = $newPassword; // Fallback to plain text
        }
        
        $stmt = $conn->prepare("UPDATE admin_users SET password = ? WHERE admin_id = ?");
        $stmt->bind_param("si", $hash, $_SESSION['admin_id']);
        
        if ($stmt->execute()) {
            $message = '<div style="color:green">Password updated successfully!</div>';
        } else {
            $message = '<div style="color:red">Error updating password: ' . $conn->error . '</div>';
        }
    } else {
        $message = '<div style="color:red">Password must be at least 8 characters</div>';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Password</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .password-box { max-width: 500px; margin: 0 auto; }
        input[type="password"] { width: 100%; padding: 8px; margin-bottom: 10px; }
        button { background: #6C63FF; color: white; border: none; padding: 10px 15px; }
    </style>
</head>
<body>
    <div class="password-box">
        <h2>Update Password</h2>
        <?= $message ?>
        <form method="POST">
            <input type="password" name="password" placeholder="New password (min 8 characters)" required>
            <button type="submit">Update Password</button>
        </form>
    </div>
</body>
</html>
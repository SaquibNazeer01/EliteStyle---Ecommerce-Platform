<?php
require_once 'includes/config.php';

// Test the stored hash directly
$admin = $conn->query("SELECT password FROM admin_users WHERE username = 'admin'")->fetch_assoc();
$hash = '$2y$10$9D7zaPz6WZDoEHz8jJ1Vp.5uJ7hQ2ZT7r9bZwIWqN1YtLd3VYfXJW';

echo "Password: admin123<br>";
echo "Stored Hash: {$admin['password']}<br>";
echo "Hash Length: " . strlen($admin['password']) . "<br>";
echo "Verification: " . (password_verify('admin123', $admin['password']) ? 'SUCCESS' : 'FAILED');

// Check against our known good hash
echo "<h3>Direct Verification</h3>";
echo "Expected Hash: $hash<br>";
echo "Verification: " . (password_verify('admin123', $hash) ? 'SUCCESS' : 'FAILED');
?>
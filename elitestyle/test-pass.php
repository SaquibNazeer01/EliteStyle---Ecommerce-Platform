<?php
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$password = 'Admin1234';

echo "Password: $password<br>";
echo "Stored Hash: $hash<br>";
echo "Verification: " . (password_verify($password, $hash) ? 'SUCCESS' : 'FAILED');

// Check PHP password compatibility
echo "<h3>PHP Info</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Bcrypt Supported: " . (defined('PASSWORD_BCRYPT') ? 'Yes' : 'No');
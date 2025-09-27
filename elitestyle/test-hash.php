<?php
$hash = '$2y$10$Wdjw5kUO9J7O.5qQ3ZzXe.XrYd9LQ1sT0Vf2uDc4Gb7KvN1pQW6S';
$password = 'Admin1234';

echo "Password: $password<br>";
echo "Hash: $hash<br>";
echo "Verification: " . (password_verify($password, $hash)) ? 'SUCCESS' : 'FAILED';

// Check PHP configuration
echo "<h3>PHP Info</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Bcrypt Supported: " . (defined('PASSWORD_BCRYPT') ? 'Yes' : 'No') . "<br>";
echo "Default Hash Algorithm: " . password_get_info($hash)['algoName'];
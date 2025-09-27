<?php
// debug.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/cart.php';

echo "<h1>Debug Check</h1>";
echo "<p>If you see this, basic PHP is working</p>";

// Test database connection
try {
    $test = $conn->query("SELECT 1");
    echo "<p>Database connection successful</p>";
} catch (Exception $e) {
    echo "<p>Database error: " . $e->getMessage() . "</p>";
}

// Test session
echo "<p>Session ID: " . session_id() . "</p>";
echo "<pre>Session data: " . print_r($_SESSION, true) . "</pre>";

// Test auth functions
echo "<p>isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "</p>";
?>
<?php
// includes/config.php

// Error reporting FIRST
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Then start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Then database connection
$conn = new mysqli('localhost', 'root', 'Bhatskb@19140', 'elitestyle');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Remove all output buffering code for now
?>
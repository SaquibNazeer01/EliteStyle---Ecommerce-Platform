<?php
// includes/products.php

require_once 'config.php';

// Get all categories
function getCategories() {
    global $conn;
    
    $result = $conn->query("SELECT * FROM categories");
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get products by category
function getProductsByCategory($category_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get all products
function getAllProducts($limit = null) {
    global $conn;
    
    $query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.category_id";
    
    if ($limit) {
        $query .= " LIMIT " . (int)$limit;
    }
    
    $result = $conn->query($query);
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get single product
function getProduct($product_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.category_id WHERE p.product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Get featured products
function getFeaturedProducts($limit = 4) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>
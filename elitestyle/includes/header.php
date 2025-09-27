<?php
// includes/header.php
require_once 'config.php';
require_once 'auth.php';
require_once 'cart.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EliteStyle | Premium Fashion Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="logo">Elite<span>Style</span></a>
        <div class="nav-links">
            <?php 
            $categories = getCategories();
            foreach ($categories as $category): ?>
                <a href="products.php?category=<?= $category['category_id'] ?>"><?= htmlspecialchars($category['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="nav-icons">
            <a href="cart.php"><i class="fas fa-shopping-bag"></i> <span class="cart-count"><?= getCartCount() ?></span></a>
            <?php if (isLoggedIn()): ?>
                <a href="profile.php"><i class="fas fa-user"></i></a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i></a>
            <?php else: ?>
                <a href="login.php"><i class="fas fa-sign-in-alt"></i></a>
            <?php endif; ?>
        </div>
    </nav>
<?php
require_once 'includes/header.php';
?>

<!-- Hero Section with inline background image style -->
<section class="hero" style="background-image: url('assets/images/hero-bg.png'); background-size: cover; background-position: center;">
    <div class="hero-content">
        <h1>New Season Arrivals</h1>
        <p>Discover Our Curated Collection</p>
        <a href="products.php" class="cta-button">Shop Now</a>
    </div>
</section>

<!-- Categories -->
<section class="categories">
    <h2>Shop By Category</h2>
    <div class="grid">
        <?php foreach (getCategories() as $category): ?>
        <div class="category-card">
            <a href="products.php?category=<?= $category['category_id'] ?>">
                <img src="assets/images/<?= htmlspecialchars($category['slug']) ?>.png" alt="<?= htmlspecialchars($category['name']) ?>">
                <h3><?= htmlspecialchars($category['name']) ?></h3>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Products -->
<section class="products">
    <h2>Trending Now</h2>
    <div class="grid">
        <?php foreach (getFeaturedProducts(8) as $product): ?>
        <div class="product-card">
            <a href="product-detail.php?id=<?= $product['product_id'] ?>">
                <img src="assets/images/products/<?= htmlspecialchars($product['image'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p>$<?= number_format($product['price'], 2) ?></p>
            </a>
            <form action="add-to-cart.php" method="post">
                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>">
                <button type="submit">Add to Cart</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>
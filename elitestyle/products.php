<?php
require_once 'includes/header.php';
require_once 'includes/products.php';

$category_id = $_GET['category'] ?? null;
$category_name = "All Products";

if ($category_id) {
    $products = getProductsByCategory($category_id);
    foreach (getCategories() as $cat) {
        if ($cat['category_id'] == $category_id) {
            $category_name = $cat['name'];
            break;
        }
    }
} else {
    $products = getAllProducts();
}
?>

<section class="products">
    <h2><?= htmlspecialchars($category_name) ?></h2>
    <div class="product-filters">
        <form method="get" action="products.php">
            <select name="sort">
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
                <option value="newest">Newest Arrivals</option>
                <option value="popular">Most Popular</option>
            </select>
            <?php if ($category_id): ?>
                <input type="hidden" name="category" value="<?= $category_id ?>">
            <?php endif; ?>
            <button type="submit">Sort</button>
        </form>
    </div>
    <div class="grid">
        <?php if (empty($products)): ?>
            <p>No products found in this category.</p>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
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
        <?php endif; ?>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>
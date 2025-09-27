<?php
require_once 'includes/header.php';
require_once 'includes/products.php';

if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = $_GET['id'];
$product = getProduct($product_id);

if (!$product) {
    header("Location: products.php");
    exit();
}

$price = getProductPrice($product);
?>

<section class="product-detail">
    <div class="product-images">
        <img src="assets/images/products/<?= htmlspecialchars($product['image'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    </div>
    <div class="product-info">
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p class="price">
            <?php if ($price['has_discount']): ?>
                <span class="original-price">$<?= number_format($price['original'], 2) ?></span>
                <span class="discounted-price">$<?= number_format($price['discounted'], 2) ?></span>
                <span class="discount-badge">
                    <?= $price['discount_type'] === 'percentage' ? 
                        $price['discount_value'] . '% OFF' : 
                        '$' . $price['discount_value'] . ' OFF' ?>
                </span>
                <?php 
                $time_left = strtotime($product['end_date']) - time();
                if ($time_left < 86400): ?>
                    <span class="time-left">
                        <i class="fas fa-clock"></i> Ends in <?= gmdate("H\h i\m", $time_left) ?>
                    </span>
                <?php endif; ?>
            <?php else: ?>
                $<?= number_format($price['original'], 2) ?>
            <?php endif; ?>
        </p>
        <p class="category">Category: <?= htmlspecialchars($product['category_name']) ?></p>
        <p class="stock"><?= $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?></p>
        
        <div class="description">
            <h3>Description</h3>
            <p><?= htmlspecialchars($product['description']) ?></p>
        </div>
        
        <?php if ($product['stock_quantity'] > 0): ?>
        <form action="add-to-cart.php" method="post" class="add-to-cart">
            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
            <input type="hidden" name="price" value="<?= $price['discounted'] ?>">
            <input type="hidden" name="original_price" value="<?= $price['original'] ?>">
            <label for="quantity">Quantity:</label>
            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>">
            <button type="submit">Add to Cart</button>
        </form>
        <?php else: ?>
        <p class="out-of-stock">This product is currently out of stock.</p>
        <?php endif; ?>
    </div>
</section>

<section class="related-products">
    <h2>You May Also Like</h2>
    <div class="grid">
        <?php 
        $related_products = getProductsByCategory($product['category_id']);
        $displayed = 0;
        foreach ($related_products as $related): 
            if ($related['product_id'] != $product['product_id'] && $displayed < 4): 
                $displayed++;
                $related_price = getProductPrice($related);
        ?>
        <div class="product-card">
            <a href="product-detail.php?id=<?= $related['product_id'] ?>">
                <img src="assets/images/products/<?= htmlspecialchars($related['image'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($related['name']) ?>">
                <h3><?= htmlspecialchars($related['name']) ?></h3>
                <p class="price">
                    <?php if ($related_price['has_discount']): ?>
                        <span class="original-price">$<?= number_format($related_price['original'], 2) ?></span>
                        <span class="discounted-price">$<?= number_format($related_price['discounted'], 2) ?></span>
                    <?php else: ?>
                        $<?= number_format($related_price['original'], 2) ?>
                    <?php endif; ?>
                </p>
            </a>
        </div>
        <?php 
            endif;
        endforeach; 
        ?>
    </div>
</section>

<style>
    .original-price {
        text-decoration: line-through;
        color: #999;
        margin-right: 5px;
    }
    .discounted-price {
        color: #e63946;
        font-weight: bold;
    }
    .discount-badge {
        background: #e63946;
        color: white;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 0.9em;
        margin-left: 10px;
    }
    .time-left {
        display: block;
        color: #e63946;
        font-size: 0.9em;
        margin-top: 5px;
    }
    .time-left i {
        margin-right: 5px;
    }
</style>

<?php
require_once 'includes/footer.php';
?>
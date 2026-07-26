<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();
$pageTitle = 'Wishlist | Croulex';
$stmt = db()->prepare("
    SELECT w.id as wish_id, p.*, 
           (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM wishlists w
    JOIN products p ON p.id = w.product_id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([currentUserId()]);
$items = $stmt->fetchAll();
require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <h1 class="section-title">Wishlist</h1>
        <div class="section-divider"></div>
        <?php if (empty($items)): ?>
            <div class="glass-card text-center py-5">
                <i class="far fa-heart fa-3x text-gold mb-3"></i>
                <h4>Your wishlist is empty</h4>
                <a href="<?= APP_URL ?>/products/index.php" class="btn btn-gold mt-3">Explore Collections</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($items as $product): ?>
                <div class="col-6 col-md-3">
                    <div class="product-card">
                        <div class="product-card-img">
                            <a href="<?= APP_URL ?>/products/view.php?slug=<?= e($product['slug']) ?>">
                                <img src="<?= productImage($product['primary_image'] ?? null) ?>" alt="">
                            </a>
                        </div>
                        <div class="product-card-body">
                            <h3 class="product-name"><a href="<?= APP_URL ?>/products/view.php?slug=<?= e($product['slug']) ?>"><?= e($product['name']) ?></a></h3>
                            <div class="product-price"><span class="price-current"><?= formatMoney((float)$product['price']) ?></span></div>
                            <button class="btn btn-gold btn-sm mt-2 w-100" onclick="addToCart(<?= (int)$product['id'] ?>)">Add to Bag</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/init.php';

$slug = clean($_GET['slug'] ?? '');
if (!$slug) {
    redirect(APP_URL . '/products/index.php');
}

$stmt = db()->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.slug = ? AND p.is_active = 1
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Product not found.');
    redirect(APP_URL . '/products/index.php');
}

// Increment views
db()->prepare("UPDATE products SET views_count = views_count + 1 WHERE id = ?")->execute([$product['id']]);

$images = db()->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order")->execute([$product['id']]) ? db()->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order") : null;
$imgStmt = db()->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order");
$imgStmt->execute([$product['id']]);
$images = $imgStmt->fetchAll();

$specs = $product['specifications'] ? json_decode($product['specifications'], true) : [];

$reviewsStmt = db()->prepare("
    SELECT r.*, u.first_name, u.last_name
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    WHERE r.product_id = ? AND r.is_approved = 1 AND r.is_hidden = 0
    ORDER BY r.created_at DESC LIMIT 10
");
$reviewsStmt->execute([$product['id']]);
$reviews = $reviewsStmt->fetchAll();

$pageTitle = e($product['name']) . ' | Croulex';
$discount = discountPercent((float)$product['price'], $product['compare_price'] ? (float)$product['compare_price'] : null);

require_once INCLUDES_PATH . '/header.php';
?>

<section class="section-padding">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb" style="--bs-breadcrumb-divider-color: var(--text-muted);">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/index.php" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/products/index.php" class="text-secondary text-decoration-none">Boutique</a></li>
                <li class="breadcrumb-item text-gold active"><?= e($product['name']) ?></li>
            </ol>
        </nav>

        <div class="row g-5">
            <div class="col-lg-6" data-aos="fade-right">
                <div class="product-gallery">
                    <div class="main-image mb-3 glass-card p-3 text-center">
                        <img id="mainProductImg" src="<?= productImage($images[0]['image_path'] ?? null) ?>" alt="<?= e($product['name']) ?>" class="img-fluid" style="max-height: 480px; object-fit: contain;">
                    </div>
                    <?php if (count($images) > 1): ?>
                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                        <?php foreach ($images as $img): ?>
                            <img src="<?= productImage($img['image_path']) ?>" class="rounded" style="width: 70px; height: 70px; object-fit: cover; cursor: pointer; border: 1px solid var(--border-subtle);"
                                 onclick="document.getElementById('mainProductImg').src=this.src">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-left">
                <div class="product-collection mb-2"><?= e($product['collection'] ?? $product['category_name'] ?? '') ?></div>
                <h1 class="mb-2" style="font-family: var(--font-display); font-size: 2rem;"><?= e($product['name']) ?></h1>
                <p class="text-secondary mb-2">SKU: <?= e($product['sku']) ?></p>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <?= renderStars((float)$product['avg_rating']) ?>
                    <span class="text-secondary" style="font-size: 0.9rem;">(<?= (int)$product['review_count'] ?> reviews)</span>
                </div>

                <div class="product-price mb-4">
                    <span class="price-current" style="font-size: 1.8rem;"><?= formatMoney((float)$product['price']) ?></span>
                    <?php if ($product['compare_price'] > $product['price']): ?>
                        <span class="price-compare"><?= formatMoney((float)$product['compare_price']) ?></span>
                        <?php if ($discount): ?><span class="price-discount">-<?= $discount ?>%</span><?php endif; ?>
                    <?php endif; ?>
                </div>

                <p class="text-secondary mb-4"><?= e($product['short_description'] ?? '') ?></p>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <button class="btn btn-gold px-4" onclick="addToCart(<?= (int)$product['id'] ?>)">
                        <i class="fas fa-shopping-bag me-2"></i>Add to Bag
                    </button>
                    <button class="btn btn-outline-gold" onclick="addToWishlist(<?= (int)$product['id'] ?>)">
                        <i class="far fa-heart me-2"></i>Wishlist
                    </button>
                    <a href="<?= APP_URL ?>/checkout/index.php?buy_now=<?= (int)$product['id'] ?>" class="btn btn-dark-luxury">Buy Now</a>
                </div>

                <p class="mb-1"><i class="fas fa-box text-gold me-2"></i>
                    <?= $product['stock_quantity'] > 0 ? '<span class="text-success">In Stock (' . (int)$product['stock_quantity'] . ' available)</span>' : '<span class="text-danger">Out of Stock</span>' ?>
                </p>
                <p class="text-secondary small"><i class="fas fa-shipping-fast text-gold me-2"></i>Complimentary shipping on orders over <?= formatMoney(FREE_SHIPPING_THRESHOLD) ?></p>
            </div>
        </div>

        <!-- Description & Specs -->
        <div class="row mt-5 g-4">
            <div class="col-lg-8">
                <div class="glass-card">
                    <h4 class="text-gold mb-3">Description</h4>
                    <p class="text-secondary"><?= nl2br(e($product['description'] ?? '')) ?></p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="glass-card">
                    <h4 class="text-gold mb-3">Specifications</h4>
                    <?php if ($specs): ?>
                        <table class="table table-luxury mb-0">
                            <?php foreach ($specs as $key => $val): ?>
                                <tr>
                                    <td class="text-secondary text-capitalize"><?= e(str_replace('_', ' ', $key)) ?></td>
                                    <td class="text-end"><?= e($val) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php else: ?>
                        <p class="text-secondary mb-0">Specifications available upon request.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Reviews -->
        <div class="mt-5">
            <h3 class="section-title text-start mb-4">Client Reviews</h3>
            <?php if (empty($reviews)): ?>
                <p class="text-secondary">No reviews yet. Be the first to share your experience after purchase.</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <div class="glass-card mb-3">
                        <div class="d-flex justify-content-between">
                            <strong><?= e($rev['first_name'] . ' ' . substr($rev['last_name'], 0, 1) . '.') ?></strong>
                            <?= renderStars((float)$rev['rating']) ?>
                        </div>
                        <?php if ($rev['title']): ?><h6 class="mt-2 mb-1"><?= e($rev['title']) ?></h6><?php endif; ?>
                        <p class="text-secondary mb-1"><?= e($rev['comment']) ?></p>
                        <small class="text-muted-luxury"><?= timeAgo($rev['created_at']) ?><?= $rev['is_verified'] ? ' · Verified Purchase' : '' ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

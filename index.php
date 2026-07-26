<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Croulex | The Crown of Time — Luxury Watches';

// Fetch featured products
$stmt = db()->query("
    SELECT p.*, 
           (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM products p
    WHERE p.is_active = 1 AND p.is_featured = 1
    ORDER BY p.sales_count DESC
    LIMIT 8
");
$featured = $stmt->fetchAll();

// Categories
$cats = db()->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order LIMIT 6")->fetchAll();

require_once INCLUDES_PATH . '/header.php';
?>

<!-- Hero -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 hero-content" data-aos="fade-right">
                <p class="hero-eyebrow">Established Excellence</p>
                <h1 class="hero-title">The Crown of<br><span>Time</span></h1>
                <p class="hero-subtitle">Discover timepieces that transcend generations. Precision engineered, meticulously crafted, eternally elegant.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= APP_URL ?>/products/index.php" class="btn btn-gold">Explore Collections</a>
                    <a href="<?= APP_URL ?>/products/index.php?collection=Submariner" class="btn btn-outline-gold">Submariner</a>
                </div>
            </div>
            <div class="col-lg-6 hero-image-wrapper mt-5 mt-lg-0" data-aos="fade-left">
                <img src="https://placehold.co/500x500/0a0a0a/d4af37?text=CROULEX+SUBMARINER" alt="Croulex Submariner" class="hero-watch">
            </div>
        </div>
    </div>
</section>

<!-- Collections Strip -->
<section class="section-padding" style="padding-top: 4rem; padding-bottom: 2rem;">
    <div class="container">
        <div class="row g-3">
            <?php foreach ($cats as $i => $cat): ?>
            <div class="col-6 col-md-4 col-lg-2" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
                <a href="<?= APP_URL ?>/products/index.php?category=<?= e($cat['slug']) ?>" class="text-decoration-none">
                    <div class="glass-card text-center py-4 h-100" style="padding: 1.5rem 1rem;">
                        <i class="fas fa-watch text-gold mb-2" style="font-size: 1.5rem;"></i>
                        <h6 class="mb-0" style="font-size: 0.85rem; letter-spacing: 0.08em;"><?= e($cat['name']) ?></h6>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="section-padding">
    <div class="container">
        <h2 class="section-title" data-aos="fade-up">Featured Timepieces</h2>
        <div class="section-divider" data-aos="fade-up"></div>
        <p class="section-subtitle" data-aos="fade-up">Icons of precision and prestige, carefully selected for the discerning collector.</p>

        <div class="row g-4">
            <?php foreach ($featured as $i => $product): 
                $discount = discountPercent((float)$product['price'], $product['compare_price'] ? (float)$product['compare_price'] : null);
            ?>
            <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $i * 60 ?>">
                <div class="product-card">
                    <div class="product-card-img">
                        <?php if ($discount): ?>
                            <span class="product-badge">-<?= $discount ?>%</span>
                        <?php elseif ($product['is_featured']): ?>
                            <span class="product-badge">Featured</span>
                        <?php endif; ?>
                        <div class="product-actions">
                            <button class="btn-action" onclick="addToWishlist(<?= (int)$product['id'] ?>)" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="btn-action" onclick="addToCart(<?= (int)$product['id'] ?>)" title="Add to Bag">
                                <i class="fas fa-shopping-bag"></i>
                            </button>
                        </div>
                        <a href="<?= APP_URL ?>/products/view.php?slug=<?= e($product['slug']) ?>">
                            <img src="<?= productImage($product['primary_image'] ?? null) ?>" alt="<?= e($product['name']) ?>">
                        </a>
                    </div>
                    <div class="product-card-body">
                        <div class="product-collection"><?= e($product['collection'] ?? 'Collection') ?></div>
                        <h3 class="product-name">
                            <a href="<?= APP_URL ?>/products/view.php?slug=<?= e($product['slug']) ?>"><?= e($product['name']) ?></a>
                        </h3>
                        <?= renderStars((float)$product['avg_rating']) ?>
                        <div class="product-price">
                            <span class="price-current"><?= formatMoney((float)$product['price']) ?></span>
                            <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                <span class="price-compare"><?= formatMoney((float)$product['compare_price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5" data-aos="fade-up">
            <a href="<?= APP_URL ?>/products/index.php" class="btn btn-outline-gold">View All Watches</a>
        </div>
    </div>
</section>

<!-- Heritage Banner -->
<section class="section-padding" style="background: linear-gradient(135deg, #0d0d0d, #14100a);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0" data-aos="fade-right">
                <p class="hero-eyebrow">The Croulex Standard</p>
                <h2 class="section-title text-start">Superlative<br>Chronometer</h2>
                <p class="text-secondary mb-4" style="max-width: 420px;">
                    Every Croulex movement is certified as a Superlative Chronometer. Tested beyond industry standards, our timepieces deliver exceptional precision, reliability, and longevity.
                </p>
                <a href="<?= APP_URL ?>/products/index.php" class="btn btn-gold">Discover the Difference</a>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="glass-card text-center">
                            <div class="stat-value">-2/+2</div>
                            <div class="stat-label">Seconds/Day</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="glass-card text-center">
                            <div class="stat-value">70h</div>
                            <div class="stat-label">Power Reserve</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="glass-card text-center">
                            <div class="stat-value">300m</div>
                            <div class="stat-label">Water Resistance</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="glass-card text-center">
                            <div class="stat-value">∞</div>
                            <div class="stat-label">Legacy</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="section-padding text-center">
    <div class="container" data-aos="zoom-in">
        <h2 class="section-title">Begin Your Journey</h2>
        <div class="section-divider"></div>
        <p class="section-subtitle">Schedule a private consultation with our client advisors or explore our boutique collections online.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="<?= APP_URL ?>/contact.php" class="btn btn-gold">Private Consultation</a>
            <a href="<?= APP_URL ?>/products/index.php" class="btn btn-outline-gold">Shop Now</a>
        </div>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

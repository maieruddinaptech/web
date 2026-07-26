<?php
require_once __DIR__ . '/../includes/init.php';
$pageTitle = 'Boutique | Croulex Luxury Watches';

$q = clean($_GET['q'] ?? '');
$collection = clean($_GET['collection'] ?? '');
$category = clean($_GET['category'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sort = clean($_GET['sort'] ?? 'featured');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$where = ['p.is_active = 1'];
$params = [];

if ($q) {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.collection LIKE ? OR p.short_description LIKE ?)';
    $like = '%' . $q . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($collection) {
    $where[] = 'p.collection = ?';
    $params[] = $collection;
}
if ($category) {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
if ($minPrice !== null) {
    $where[] = 'p.price >= ?';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'p.price <= ?';
    $params[] = $maxPrice;
}

$whereSql = implode(' AND ', $where);

$orderBy = match($sort) {
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'newest' => 'p.created_at DESC',
    'rating' => 'p.avg_rating DESC',
    default => 'p.is_featured DESC, p.sales_count DESC'
};

$countStmt = db()->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = db()->prepare("
    SELECT p.*, c.name as category_name,
           (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$products = $stmt->fetchAll();

$collections = db()->query("SELECT DISTINCT collection FROM products WHERE is_active = 1 AND collection IS NOT NULL ORDER BY collection")->fetchAll(PDO::FETCH_COLUMN);
$categories = db()->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order")->fetchAll();

require_once INCLUDES_PATH . '/header.php';
?>

<section class="section-padding">
    <div class="container">
        <h1 class="section-title" data-aos="fade-up">The Boutique</h1>
        <div class="section-divider" data-aos="fade-up"></div>
        <p class="section-subtitle" data-aos="fade-up">Explore our complete collection of exceptional timepieces.</p>

        <div class="row g-4">
            <!-- Filters -->
            <div class="col-lg-3">
                <div class="filter-sidebar" data-aos="fade-right">
                    <form method="GET" action="">
                        <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                        <h6 class="filter-title">Search</h6>
                        <input type="text" name="q" class="form-control mb-3" placeholder="Search..." value="<?= e($q) ?>">

                        <h6 class="filter-title">Collection</h6>
                        <select name="collection" class="form-select mb-3" onchange="this.form.submit()">
                            <option value="">All Collections</option>
                            <?php foreach ($collections as $col): ?>
                                <option value="<?= e($col) ?>" <?= $collection === $col ? 'selected' : '' ?>><?= e($col) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <h6 class="filter-title">Category</h6>
                        <select name="category" class="form-select mb-3" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat['slug']) ?>" <?= $category === $cat['slug'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <h6 class="filter-title">Price Range</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><input type="number" name="min_price" class="form-control" placeholder="Min" value="<?= $minPrice !== null ? e($minPrice) : '' ?>"></div>
                            <div class="col-6"><input type="number" name="max_price" class="form-control" placeholder="Max" value="<?= $maxPrice !== null ? e($maxPrice) : '' ?>"></div>
                        </div>

                        <h6 class="filter-title">Sort By</h6>
                        <select name="sort" class="form-select mb-3" onchange="this.form.submit()">
                            <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top Rated</option>
                        </select>

                        <button type="submit" class="btn btn-gold w-100">Apply Filters</button>
                        <a href="<?= APP_URL ?>/products/index.php" class="btn btn-outline-gold w-100 mt-2">Clear</a>
                    </form>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <p class="text-secondary mb-0"><?= $total ?> timepiece<?= $total !== 1 ? 's' : '' ?> found</p>
                </div>

                <?php if (empty($products)): ?>
                    <div class="glass-card text-center py-5">
                        <i class="fas fa-search fa-3x text-gold mb-3"></i>
                        <h4>No watches found</h4>
                        <p class="text-secondary">Try adjusting your filters or search terms.</p>
                        <a href="<?= APP_URL ?>/products/index.php" class="btn btn-gold">View All</a>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($products as $i => $product):
                            $discount = discountPercent((float)$product['price'], $product['compare_price'] ? (float)$product['compare_price'] : null);
                        ?>
                        <div class="col-6 col-md-4" data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 50 ?>">
                            <div class="product-card">
                                <div class="product-card-img">
                                    <?php if ($discount): ?><span class="product-badge">-<?= $discount ?>%</span><?php endif; ?>
                                    <div class="product-actions">
                                        <button class="btn-action" onclick="addToWishlist(<?= (int)$product['id'] ?>)"><i class="far fa-heart"></i></button>
                                        <button class="btn-action" onclick="addToCart(<?= (int)$product['id'] ?>)"><i class="fas fa-shopping-bag"></i></button>
                                    </div>
                                    <a href="<?= APP_URL ?>/products/view.php?slug=<?= e($product['slug']) ?>">
                                        <img src="<?= productImage($product['primary_image'] ?? null) ?>" alt="<?= e($product['name']) ?>">
                                    </a>
                                </div>
                                <div class="product-card-body">
                                    <div class="product-collection"><?= e($product['collection'] ?? '') ?></div>
                                    <h3 class="product-name"><a href="<?= APP_URL ?>/products/view.php?slug=<?= e($product['slug']) ?>"><?= e($product['name']) ?></a></h3>
                                    <?= renderStars((float)$product['avg_rating']) ?>
                                    <div class="product-price">
                                        <span class="price-current"><?= formatMoney((float)$product['price']) ?></span>
                                        <?php if ($product['compare_price'] > $product['price']): ?>
                                            <span class="price-compare"><?= formatMoney((float)$product['compare_price']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <nav class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" style="background:<?= $p === $page ? 'var(--gold)' : 'transparent' ?>;border-color:var(--border-subtle);color:<?= $p === $page ? '#0a0a0a' : 'var(--text-secondary)' ?>;"
                                       href="?page=<?= $p ?>&q=<?= urlencode($q) ?>&collection=<?= urlencode($collection) ?>&category=<?= urlencode($category) ?>&sort=<?= urlencode($sort) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

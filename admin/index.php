<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Admin Dashboard | Croulex';
$stats = [
    'orders' => (int)db()->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'revenue' => (float)db()->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
    'customers' => (int)db()->query("SELECT COUNT(*) FROM users WHERE is_admin=0")->fetchColumn(),
    'products' => (int)db()->query("SELECT COUNT(*) FROM products")->fetchColumn(),
];
require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <h1 class="section-title text-start">Admin Dashboard</h1>
        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $stats['orders'] ?></div><div class="stat-label">Orders</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= formatMoney($stats['revenue']) ?></div><div class="stat-label">Revenue</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $stats['customers'] ?></div><div class="stat-label">Customers</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $stats['products'] ?></div><div class="stat-label">Products</div></div></div>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <a href="<?= APP_URL ?>/admin/products.php" class="glass-card d-block text-decoration-none text-center py-4">
                    <i class="fas fa-watch text-gold fa-2x mb-2"></i>
                    <h6 class="text-white mb-0">Manage Products</h6>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= APP_URL ?>/admin/orders.php" class="glass-card d-block text-decoration-none text-center py-4">
                    <i class="fas fa-box text-gold fa-2x mb-2"></i>
                    <h6 class="text-white mb-0">Manage Orders</h6>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= APP_URL ?>/index.php" class="glass-card d-block text-decoration-none text-center py-4">
                    <i class="fas fa-store text-gold fa-2x mb-2"></i>
                    <h6 class="text-white mb-0">View Storefront</h6>
                </a>
            </div>
        </div>
        <p class="text-secondary mt-4 mb-0 small">All admin routes are protected by requireAdmin(). Extend further for users, reviews, messages, and newsletter export.</p>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();
$pageTitle = 'My Account | Croulex';
$user = getCurrentUser();

// Recent orders
$stmt = db()->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([currentUserId()]);
$orders = $stmt->fetchAll();

$orderCount = db()->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$orderCount->execute([currentUserId()]);
$orderCount = (int)$orderCount->fetchColumn();

require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <h1 class="section-title text-start mb-4">Welcome, <?= e($user['first_name']) ?></h1>
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="dashboard-sidebar">
                    <a href="<?= APP_URL ?>/user/dashboard.php" class="nav-link active"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="<?= APP_URL ?>/user/profile.php" class="nav-link"><i class="fas fa-user me-2"></i>Profile</a>
                    <a href="<?= APP_URL ?>/user/orders.php" class="nav-link"><i class="fas fa-box me-2"></i>Orders</a>
                    <a href="<?= APP_URL ?>/user/wishlist.php" class="nav-link"><i class="fas fa-heart me-2"></i>Wishlist</a>
                    <a href="<?= APP_URL ?>/cart/index.php" class="nav-link"><i class="fas fa-shopping-bag me-2"></i>Bag</a>
                    <a href="<?= APP_URL ?>/auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </div>
            <div class="col-lg-9">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?= $orderCount ?></div>
                            <div class="stat-label">Orders</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?= getWishlistCount() ?></div>
                            <div class="stat-label">Wishlist</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?= getCartCount() ?></div>
                            <div class="stat-label">In Bag</div>
                        </div>
                    </div>
                </div>

                <div class="glass-card">
                    <h5 class="text-gold mb-3">Recent Orders</h5>
                    <?php if (empty($orders)): ?>
                        <p class="text-secondary mb-0">No orders yet. <a href="<?= APP_URL ?>/products/index.php" class="text-gold">Start shopping</a></p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-luxury mb-0">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $o): ?>
                                    <tr>
                                        <td><a href="<?= APP_URL ?>/user/order-view.php?id=<?= (int)$o['id'] ?>" class="text-gold text-decoration-none"><?= e($o['order_number']) ?></a></td>
                                        <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                                        <td><span class="badge-status badge-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                                        <td><?= formatMoney((float)$o['total_amount']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

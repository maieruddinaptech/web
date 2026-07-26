<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();
$pageTitle = 'My Orders | Croulex';

$stmt = db()->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([currentUserId()]);
$orders = $stmt->fetchAll();

// Cancel action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    requireCsrf();
    $oid = (int)$_POST['order_id'];
    $stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status IN ('pending','processing')");
    $stmt->execute([$oid, currentUserId()]);
    $order = $stmt->fetch();
    if ($order) {
        db()->prepare("UPDATE orders SET status = 'cancelled', cancelled_at = NOW(), cancelled_reason = 'Cancelled by customer' WHERE id = ?")
            ->execute([$oid]);
        // Restore stock
        $items = db()->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
        $items->execute([$oid]);
        foreach ($items->fetchAll() as $it) {
            db()->prepare("UPDATE products SET stock_quantity = stock_quantity + ?, sales_count = GREATEST(0, sales_count - ?) WHERE id = ?")
                ->execute([$it['quantity'], $it['quantity'], $it['product_id']]);
        }
        setFlash('success', 'Order cancelled successfully.');
        logActivity('order_cancelled', 'Order #' . $order['order_number']);
    }
    redirect(APP_URL . '/user/orders.php');
}

require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="dashboard-sidebar">
                    <a href="<?= APP_URL ?>/user/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="<?= APP_URL ?>/user/profile.php" class="nav-link"><i class="fas fa-user me-2"></i>Profile</a>
                    <a href="<?= APP_URL ?>/user/orders.php" class="nav-link active"><i class="fas fa-box me-2"></i>Orders</a>
                    <a href="<?= APP_URL ?>/user/wishlist.php" class="nav-link"><i class="fas fa-heart me-2"></i>Wishlist</a>
                    <a href="<?= APP_URL ?>/cart/index.php" class="nav-link"><i class="fas fa-shopping-bag me-2"></i>Bag</a>
                    <a href="<?= APP_URL ?>/auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </div>
            <div class="col-lg-9">
                <h1 class="section-title text-start mb-4">My Orders</h1>
                <?php if (empty($orders)): ?>
                    <div class="glass-card text-center py-5">
                        <i class="fas fa-box-open fa-3x text-gold mb-3"></i>
                        <h4>No orders yet</h4>
                        <a href="<?= APP_URL ?>/products/index.php" class="btn btn-gold mt-3">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <div class="glass-card mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <div>
                                <strong class="text-gold"><?= e($o['order_number']) ?></strong>
                                <span class="text-secondary ms-2"><?= date('M j, Y', strtotime($o['created_at'])) ?></span>
                            </div>
                            <span class="badge-status badge-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center">
                            <div>
                                <span class="text-secondary">Total: </span>
                                <strong class="text-gold"><?= formatMoney((float)$o['total_amount']) ?></strong>
                                <?php if ($o['tracking_number']): ?>
                                    <br><small class="text-secondary">Tracking: <?= e($o['tracking_number']) ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2 mt-2 mt-md-0">
                                <a href="<?= APP_URL ?>/user/order-view.php?id=<?= (int)$o['id'] ?>" class="btn btn-outline-gold btn-sm">Details</a>
                                <?php if (in_array($o['status'], ['pending', 'processing'])): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Cancel this order?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <button type="submit" name="cancel_order" class="btn btn-sm" style="border:1px solid var(--danger);color:var(--danger);background:transparent;">Cancel</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

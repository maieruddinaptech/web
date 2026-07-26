<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$id, currentUserId()]);
$order = $stmt->fetch();
if (!$order) {
    setFlash('error', 'Order not found.');
    redirect(APP_URL . '/user/orders.php');
}

$items = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$id]);
$items = $items->fetchAll();

$pageTitle = 'Order ' . $order['order_number'] . ' | Croulex';
require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <a href="<?= APP_URL ?>/user/orders.php" class="text-gold text-decoration-none mb-4 d-inline-block"><i class="fas fa-arrow-left me-2"></i>Back to Orders</a>
        <div class="glass-card">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2 class="mb-1" style="font-family:var(--font-display);"><?= e($order['order_number']) ?></h2>
                    <p class="text-secondary mb-0"><?= date('F j, Y · H:i', strtotime($order['created_at'])) ?></p>
                </div>
                <span class="badge-status badge-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <h6 class="text-gold text-uppercase mb-2" style="font-size:0.75rem;">Shipping Address</h6>
                    <p class="mb-0">
                        <?= e($order['shipping_full_name']) ?><br>
                        <?= e($order['shipping_address']) ?><br>
                        <?= e($order['shipping_city']) ?>, <?= e($order['shipping_country']) ?> <?= e($order['shipping_postal_code']) ?><br>
                        <?= e($order['shipping_phone']) ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-gold text-uppercase mb-2" style="font-size:0.75rem;">Payment & Shipping</h6>
                    <p class="mb-0">
                        Method: <?= e(strtoupper($order['payment_method'])) ?><br>
                        Status: <?= e(ucfirst($order['payment_status'])) ?><br>
                        Shipping: <?= e(ucfirst($order['shipping_method'])) ?>
                        <?php if ($order['tracking_number']): ?><br>Tracking: <?= e($order['tracking_number']) ?><?php endif; ?>
                    </p>
                </div>
            </div>

            <h6 class="text-gold text-uppercase mb-3" style="font-size:0.75rem;">Items</h6>
            <div class="table-responsive">
                <table class="table table-luxury">
                    <thead>
                        <tr><th>Product</th><th>SKU</th><th>Qty</th><th>Price</th><th>Total</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= e($it['product_name']) ?></td>
                            <td><?= e($it['product_sku']) ?></td>
                            <td><?= (int)$it['quantity'] ?></td>
                            <td><?= formatMoney((float)$it['unit_price']) ?></td>
                            <td class="text-gold"><?= formatMoney((float)$it['total_price']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-end mt-3">
                <div class="summary-row justify-content-end gap-5"><span>Subtotal</span><span><?= formatMoney((float)$order['subtotal']) ?></span></div>
                <div class="summary-row justify-content-end gap-5"><span>Shipping</span><span><?= formatMoney((float)$order['shipping_cost']) ?></span></div>
                <div class="summary-row justify-content-end gap-5"><span>Tax</span><span><?= formatMoney((float)$order['tax_amount']) ?></span></div>
                <?php if ($order['discount_amount'] > 0): ?>
                <div class="summary-row justify-content-end gap-5"><span>Discount</span><span class="text-success">-<?= formatMoney((float)$order['discount_amount']) ?></span></div>
                <?php endif; ?>
                <div class="summary-row total justify-content-end gap-5"><span>Total</span><span><?= formatMoney((float)$order['total_amount']) ?></span></div>
            </div>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

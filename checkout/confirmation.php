<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();

$orderId = $_SESSION['last_order_id'] ?? null;
$orderNumber = $_SESSION['last_order_number'] ?? null;

if (!$orderId) {
    redirect(APP_URL . '/user/orders.php');
}

$stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, currentUserId()]);
$order = $stmt->fetch();

if (!$order) {
    redirect(APP_URL . '/user/orders.php');
}

$itemsStmt = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order Confirmed | Croulex';
unset($_SESSION['last_order_id'], $_SESSION['last_order_number']);

require_once INCLUDES_PATH . '/header.php';
?>

<section class="section-padding">
    <div class="container">
        <div class="text-center mb-5" data-aos="zoom-in">
            <div class="mb-4">
                <i class="fas fa-check-circle text-gold" style="font-size: 4rem;"></i>
            </div>
            <h1 class="section-title">Thank You</h1>
            <div class="section-divider"></div>
            <p class="section-subtitle">Your order has been received and is being prepared with the utmost care.</p>
            <p class="text-gold fs-5">Order <?= e($order['order_number']) ?></p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="glass-card" data-aos="fade-up">
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <h6 class="text-gold text-uppercase" style="font-size:0.75rem;letter-spacing:0.1em;">Shipping To</h6>
                            <p class="mb-0">
                                <?= e($order['shipping_full_name']) ?><br>
                                <?= e($order['shipping_address']) ?><br>
                                <?= e($order['shipping_city']) ?>, <?= e($order['shipping_country']) ?> <?= e($order['shipping_postal_code']) ?><br>
                                <?= e($order['shipping_phone']) ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-gold text-uppercase" style="font-size:0.75rem;letter-spacing:0.1em;">Order Details</h6>
                            <p class="mb-0">
                                Status: <span class="badge-status badge-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span><br>
                                Payment: <?= e(strtoupper($order['payment_method'])) ?><br>
                                Shipping: <?= e(ucfirst($order['shipping_method'])) ?><br>
                                Date: <?= date('F j, Y', strtotime($order['created_at'])) ?>
                            </p>
                        </div>
                    </div>

                    <h6 class="text-gold text-uppercase mb-3" style="font-size:0.75rem;letter-spacing:0.1em;">Items</h6>
                    <?php foreach ($items as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?></span>
                        <span class="text-gold"><?= formatMoney((float)$item['total_price']) ?></span>
                    </div>
                    <?php endforeach; ?>

                    <hr style="border-color: var(--border-subtle);">
                    <div class="d-flex justify-content-between">
                        <strong>Total</strong>
                        <strong class="text-gold fs-5"><?= formatMoney((float)$order['total_amount']) ?></strong>
                    </div>
                </div>

                <div class="text-center mt-4" data-aos="fade-up">
                    <a href="<?= APP_URL ?>/user/orders.php" class="btn btn-gold me-2">View Orders</a>
                    <a href="<?= APP_URL ?>/products/index.php" class="btn btn-outline-gold">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: 'success',
        title: 'Order Confirmed',
        text: 'Your order <?= e($order['order_number']) ?> has been placed successfully.',
        background: '#1a1a1a',
        color: '#f5f5f5',
        confirmButtonColor: '#d4af37'
    });
});
</script>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

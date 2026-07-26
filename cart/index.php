<?php
require_once __DIR__ . '/../includes/init.php';
$pageTitle = 'Shopping Bag | Croulex';

$items = [];
$subtotal = 0;

if (isLoggedIn()) {
    $stmt = db()->prepare("
        SELECT ci.*, p.name, p.slug, p.sku, p.stock_quantity,
               (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
        FROM cart_items ci
        JOIN carts c ON c.id = ci.cart_id
        JOIN products p ON p.id = ci.product_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([currentUserId()]);
    $items = $stmt->fetchAll();
} elseif (!empty($_SESSION['guest_cart'])) {
    foreach ($_SESSION['guest_cart'] as $g) {
        $stmt = db()->prepare("SELECT id, name, slug, sku, price, stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$g['product_id']]);
        $p = $stmt->fetch();
        if ($p) {
            $items[] = [
                'id' => 'g-' . $p['id'],
                'product_id' => $p['id'],
                'name' => $p['name'],
                'slug' => $p['slug'],
                'sku' => $p['sku'],
                'quantity' => $g['quantity'],
                'price' => $p['price'],
                'stock_quantity' => $p['stock_quantity'],
                'image' => null
            ];
        }
    }
}

foreach ($items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$shipping = $subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_STANDARD;
$tax = $subtotal * TAX_RATE;
$total = $subtotal + $shipping + $tax;

require_once INCLUDES_PATH . '/header.php';
?>

<section class="section-padding">
    <div class="container">
        <h1 class="section-title" data-aos="fade-up">Your Shopping Bag</h1>
        <div class="section-divider" data-aos="fade-up"></div>

        <?php if (empty($items)): ?>
            <div class="glass-card text-center py-5" data-aos="fade-up">
                <i class="fas fa-shopping-bag fa-3x text-gold mb-3"></i>
                <h4>Your bag is empty</h4>
                <p class="text-secondary">Discover our exceptional collections.</p>
                <a href="<?= APP_URL ?>/products/index.php" class="btn btn-gold">Explore Boutique</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <?php foreach ($items as $item): ?>
                    <div class="cart-item" data-aos="fade-up">
                        <div class="row align-items-center">
                            <div class="col-3 col-md-2">
                                <img src="<?= productImage($item['image'] ?? null) ?>" alt="" class="img-fluid rounded">
                            </div>
                            <div class="col-9 col-md-4">
                                <h5 class="mb-1" style="font-family: var(--font-display); font-size: 1.1rem;">
                                    <a href="<?= APP_URL ?>/products/view.php?slug=<?= e($item['slug']) ?>" class="text-decoration-none text-white"><?= e($item['name']) ?></a>
                                </h5>
                                <p class="text-secondary small mb-0">SKU: <?= e($item['sku']) ?></p>
                            </div>
                            <div class="col-6 col-md-3 mt-3 mt-md-0">
                                <?php if (isLoggedIn() && is_numeric($item['id'])): ?>
                                <div class="qty-control">
                                    <button class="qty-btn" onclick="updateCartQty(<?= (int)$item['id'] ?>, <?= max(1, $item['quantity']-1) ?>)">−</button>
                                    <span class="qty-value"><?= (int)$item['quantity'] ?></span>
                                    <button class="qty-btn" onclick="updateCartQty(<?= (int)$item['id'] ?>, <?= $item['quantity']+1 ?>)">+</button>
                                </div>
                                <?php else: ?>
                                    <span>Qty: <?= (int)$item['quantity'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="col-4 col-md-2 text-end mt-3 mt-md-0">
                                <strong class="text-gold"><?= formatMoney($item['price'] * $item['quantity']) ?></strong>
                            </div>
                            <div class="col-2 col-md-1 text-end mt-3 mt-md-0">
                                <?php if (isLoggedIn() && is_numeric($item['id'])): ?>
                                <button class="btn-action" onclick="removeFromCart(<?= (int)$item['id'] ?>)" title="Remove"><i class="fas fa-trash-alt"></i></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="col-lg-4">
                    <div class="order-summary" data-aos="fade-left">
                        <h5 class="text-gold mb-3">Order Summary</h5>
                        <div class="summary-row"><span>Subtotal</span><span><?= formatMoney($subtotal) ?></span></div>
                        <div class="summary-row"><span>Shipping</span><span><?= $shipping > 0 ? formatMoney($shipping) : 'Complimentary' ?></span></div>
                        <div class="summary-row"><span>Tax (est.)</span><span><?= formatMoney($tax) ?></span></div>
                        <div class="summary-row total"><span>Total</span><span><?= formatMoney($total) ?></span></div>

                        <?php if (isLoggedIn()): ?>
                            <a href="<?= APP_URL ?>/checkout/index.php" class="btn btn-gold w-100 mt-3">Proceed to Checkout</a>
                        <?php else: ?>
                            <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-gold w-100 mt-3">Login to Checkout</a>
                            <p class="text-secondary small text-center mt-2">or <a href="<?= APP_URL ?>/auth/register.php" class="text-gold">create an account</a></p>
                        <?php endif; ?>
                        <a href="<?= APP_URL ?>/products/index.php" class="btn btn-outline-gold w-100 mt-2">Continue Shopping</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

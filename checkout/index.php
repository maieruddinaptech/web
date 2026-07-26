<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();
$pageTitle = 'Checkout | Croulex';

$userId = currentUserId();
$user = getCurrentUser();

// Load cart
$stmt = db()->prepare("
    SELECT ci.*, p.name, p.slug, p.sku, p.stock_quantity, p.price as current_price,
           (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
    FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    JOIN products p ON p.id = ci.product_id
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

if (empty($items)) {
    setFlash('warning', 'Your bag is empty.');
    redirect(APP_URL . '/cart/index.php');
}

$subtotal = 0;
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Saved addresses
$addrStmt = db()->prepare("SELECT * FROM shipping_addresses WHERE user_id = ? ORDER BY is_default DESC");
$addrStmt->execute([$userId]);
$addresses = $addrStmt->fetchAll();

$step = (int)($_GET['step'] ?? 1);
if ($step < 1 || $step > 5) $step = 1;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_address') {
        $_SESSION['checkout'] = [
            'full_name' => clean($_POST['full_name'] ?? ''),
            'phone' => sanitizePhone($_POST['phone'] ?? ''),
            'country' => clean($_POST['country'] ?? ''),
            'city' => clean($_POST['city'] ?? ''),
            'address' => clean($_POST['address'] ?? ''),
            'postal_code' => clean($_POST['postal_code'] ?? ''),
            'save_address' => isset($_POST['save_address'])
        ];
        // Basic validation
        if (strlen($_SESSION['checkout']['full_name']) < 2 || empty($_SESSION['checkout']['phone']) || empty($_SESSION['checkout']['country'])) {
            setFlash('error', 'Please fill in all required shipping fields.');
            redirect(APP_URL . '/checkout/index.php?step=1');
        }
        redirect(APP_URL . '/checkout/index.php?step=2');
    }

    if ($action === 'save_shipping') {
        $_SESSION['checkout']['shipping_method'] = clean($_POST['shipping_method'] ?? 'standard');
        redirect(APP_URL . '/checkout/index.php?step=3');
    }

    if ($action === 'save_payment') {
        $_SESSION['checkout']['payment_method'] = clean($_POST['payment_method'] ?? 'cod');
        redirect(APP_URL . '/checkout/index.php?step=4');
    }

    if ($action === 'place_order') {
        // Final validation & create order
        $co = $_SESSION['checkout'] ?? [];
        if (empty($co['full_name']) || empty($co['shipping_method']) || empty($co['payment_method'])) {
            setFlash('error', 'Checkout session incomplete. Please start again.');
            redirect(APP_URL . '/checkout/index.php?step=1');
        }

        $shippingCost = match($co['shipping_method']) {
            'express' => SHIPPING_EXPRESS,
            'overnight' => SHIPPING_OVERNIGHT,
            default => ($subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_STANDARD)
        };
        $tax = round($subtotal * TAX_RATE, 2);
        $discount = 0;
        if (!empty($_SESSION['checkout']['coupon_discount'])) {
            $discount = (float)$_SESSION['checkout']['coupon_discount'];
        }
        $total = $subtotal + $shippingCost + $tax - $discount;
        $orderNumber = generateOrderNumber();

        try {
            db()->beginTransaction();

            $stmt = db()->prepare("
                INSERT INTO orders (
                    order_number, user_id, status, subtotal, shipping_cost, tax_amount, discount_amount, total_amount,
                    shipping_method, payment_method, payment_status,
                    shipping_full_name, shipping_phone, shipping_country, shipping_city, shipping_address, shipping_postal_code
                ) VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $paymentStatus = ($co['payment_method'] === 'cod') ? 'pending' : 'paid';
            $stmt->execute([
                $orderNumber, $userId, $subtotal, $shippingCost, $tax, $discount, $total,
                $co['shipping_method'], $co['payment_method'], $paymentStatus,
                $co['full_name'], $co['phone'], $co['country'], $co['city'], $co['address'], $co['postal_code']
            ]);
            $orderId = (int)db()->lastInsertId();

            // Order items + stock reduction
            $itemStmt = db()->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stockStmt = db()->prepare("UPDATE products SET stock_quantity = stock_quantity - ?, sales_count = sales_count + ? WHERE id = ? AND stock_quantity >= ?");
            foreach ($items as $item) {
                $lineTotal = $item['price'] * $item['quantity'];
                $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['sku'], $item['quantity'], $item['price'], $lineTotal]);
                $stockStmt->execute([$item['quantity'], $item['quantity'], $item['product_id'], $item['quantity']]);
            }

            // Payment record
            $payStmt = db()->prepare("INSERT INTO payments (order_id, payment_method, amount, status, paid_at) VALUES (?, ?, ?, ?, ?)");
            $payStmt->execute([$orderId, $co['payment_method'], $total, $paymentStatus, $paymentStatus === 'paid' ? date('Y-m-d H:i:s') : null]);

            // Clear cart
            $cartIdStmt = db()->prepare("SELECT id FROM carts WHERE user_id = ?");
            $cartIdStmt->execute([$userId]);
            $cart = $cartIdStmt->fetch();
            if ($cart) {
                db()->prepare("DELETE FROM cart_items WHERE cart_id = ?")->execute([$cart['id']]);
            }

            // Optionally save address
            if (!empty($co['save_address'])) {
                db()->prepare("INSERT INTO shipping_addresses (user_id, full_name, phone, country, city, address_line1, postal_code, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, 0)")
                    ->execute([$userId, $co['full_name'], $co['phone'], $co['country'], $co['city'], $co['address'], $co['postal_code']]);
            }

            db()->commit();
            unset($_SESSION['checkout']);
            logActivity('order_placed', 'Order ' . $orderNumber . ' placed');

            $_SESSION['last_order_id'] = $orderId;
            $_SESSION['last_order_number'] = $orderNumber;
            redirect(APP_URL . '/checkout/confirmation.php');
        } catch (Exception $e) {
            db()->rollBack();
            error_log('Checkout error: ' . $e->getMessage());
            setFlash('error', 'Unable to place order. Please try again.');
            redirect(APP_URL . '/checkout/index.php?step=4');
        }
    }
}

// Calculate for display
$co = $_SESSION['checkout'] ?? [];
$shippingMethod = $co['shipping_method'] ?? 'standard';
$shippingCost = match($shippingMethod) {
    'express' => SHIPPING_EXPRESS,
    'overnight' => SHIPPING_OVERNIGHT,
    default => ($subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_STANDARD)
};
$tax = round($subtotal * TAX_RATE, 2);
$discount = (float)($co['coupon_discount'] ?? 0);
$total = $subtotal + $shippingCost + $tax - $discount;

require_once INCLUDES_PATH . '/header.php';
?>

<section class="section-padding">
    <div class="container">
        <h1 class="section-title" data-aos="fade-up">Checkout</h1>
        <div class="section-divider" data-aos="fade-up"></div>

        <!-- Steps -->
        <div class="checkout-steps" data-aos="fade-up">
            <?php
            $steps = [1 => 'Shipping', 2 => 'Delivery', 3 => 'Payment', 4 => 'Review', 5 => 'Confirm'];
            foreach ($steps as $num => $label):
                $class = $step === $num ? 'active' : ($step > $num ? 'completed' : '');
            ?>
            <div class="step-item <?= $class ?>">
                <div class="step-number"><?= $num ?></div>
                <div class="step-label"><?= $label ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <?php if ($step === 1): ?>
                <!-- Step 1: Shipping Address -->
                <div class="glass-card" data-aos="fade-up">
                    <h4 class="text-gold mb-4">Shipping Address</h4>
                    <?php if ($addresses): ?>
                        <p class="text-secondary mb-3">Or select a saved address:</p>
                        <div class="mb-4">
                            <?php foreach ($addresses as $addr): ?>
                                <div class="form-check mb-2 p-3 border rounded" style="border-color: var(--border-subtle) !important;">
                                    <input class="form-check-input" type="radio" name="saved_addr" id="addr<?= $addr['id'] ?>"
                                           onclick="fillAddress(<?= htmlspecialchars(json_encode($addr), ENT_QUOTES) ?>)">
                                    <label class="form-check-label" for="addr<?= $addr['id'] ?>">
                                        <strong><?= e($addr['full_name']) ?></strong><br>
                                        <small class="text-secondary"><?= e($addr['address_line1']) ?>, <?= e($addr['city']) ?>, <?= e($addr['country']) ?> <?= e($addr['postal_code']) ?></small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <hr style="border-color: var(--border-subtle);">
                    <?php endif; ?>

                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="save_address">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" id="full_name" class="form-control" required value="<?= e($co['full_name'] ?? $user['first_name'] . ' ' . $user['last_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input type="tel" name="phone" id="phone" class="form-control" required value="<?= e($co['phone'] ?? $user['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Country *</label>
                                <input type="text" name="country" id="country" class="form-control" required value="<?= e($co['country'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">City *</label>
                                <input type="text" name="city" id="city" class="form-control" required value="<?= e($co['city'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address *</label>
                                <input type="text" name="address" id="address" class="form-control" required value="<?= e($co['address'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Postal Code *</label>
                                <input type="text" name="postal_code" id="postal_code" class="form-control" required value="<?= e($co['postal_code'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="checkbox" name="save_address" class="form-check-input" id="save_addr" value="1">
                                    <label class="form-check-label text-secondary" for="save_addr">Save this address for future orders</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gold mt-4">Continue to Delivery</button>
                    </form>
                </div>

                <?php elseif ($step === 2): ?>
                <!-- Step 2: Shipping Method -->
                <div class="glass-card" data-aos="fade-up">
                    <h4 class="text-gold mb-4">Shipping Method</h4>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="save_shipping">
                        <?php
                        $methods = [
                            'standard' => ['Standard Delivery', '5–7 business days', $subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_STANDARD],
                            'express' => ['Express Delivery', '2–3 business days', SHIPPING_EXPRESS],
                            'overnight' => ['Overnight', 'Next business day', SHIPPING_OVERNIGHT],
                        ];
                        foreach ($methods as $key => $m):
                        ?>
                        <div class="form-check mb-3 p-3 border rounded" style="border-color: var(--border-subtle) !important;">
                            <input class="form-check-input" type="radio" name="shipping_method" id="ship_<?= $key ?>" value="<?= $key ?>"
                                   <?= ($shippingMethod === $key) ? 'checked' : '' ?> required>
                            <label class="form-check-label w-100" for="ship_<?= $key ?>">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong><?= $m[0] ?></strong><br>
                                        <small class="text-secondary"><?= $m[1] ?></small>
                                    </div>
                                    <strong class="text-gold"><?= $m[2] > 0 ? formatMoney($m[2]) : 'Complimentary' ?></strong>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                        <div class="d-flex gap-2 mt-4">
                            <a href="?step=1" class="btn btn-outline-gold">Back</a>
                            <button type="submit" class="btn btn-gold">Continue to Payment</button>
                        </div>
                    </form>
                </div>

                <?php elseif ($step === 3): ?>
                <!-- Step 3: Payment -->
                <div class="glass-card" data-aos="fade-up">
                    <h4 class="text-gold mb-4">Payment Method</h4>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="save_payment">
                        <?php
                        $payments = [
                            'cod' => ['Cash on Delivery', 'Pay when your timepiece arrives'],
                            'card' => ['Credit / Debit Card', 'Secure demo card payment'],
                            'paypal' => ['PayPal', 'PayPal Sandbox'],
                            'stripe' => ['Stripe', 'Stripe Test Mode'],
                        ];
                        $selectedPay = $co['payment_method'] ?? 'cod';
                        foreach ($payments as $key => $p):
                        ?>
                        <div class="form-check mb-3 p-3 border rounded" style="border-color: var(--border-subtle) !important;">
                            <input class="form-check-input" type="radio" name="payment_method" id="pay_<?= $key ?>" value="<?= $key ?>"
                                   <?= $selectedPay === $key ? 'checked' : '' ?> required>
                            <label class="form-check-label" for="pay_<?= $key ?>">
                                <strong><?= $p[0] ?></strong><br>
                                <small class="text-secondary"><?= $p[1] ?></small>
                            </label>
                        </div>
                        <?php endforeach; ?>
                        <div class="d-flex gap-2 mt-4">
                            <a href="?step=2" class="btn btn-outline-gold">Back</a>
                            <button type="submit" class="btn btn-gold">Review Order</button>
                        </div>
                    </form>
                </div>

                <?php elseif ($step === 4): ?>
                <!-- Step 4: Review -->
                <div class="glass-card" data-aos="fade-up">
                    <h4 class="text-gold mb-4">Order Review</h4>

                    <h6 class="text-secondary text-uppercase mb-3" style="font-size:0.75rem;letter-spacing:0.1em;">Shipping To</h6>
                    <p class="mb-1"><strong><?= e($co['full_name'] ?? '') ?></strong></p>
                    <p class="text-secondary mb-1"><?= e($co['address'] ?? '') ?></p>
                    <p class="text-secondary mb-3"><?= e($co['city'] ?? '') ?>, <?= e($co['country'] ?? '') ?> <?= e($co['postal_code'] ?? '') ?> · <?= e($co['phone'] ?? '') ?></p>

                    <h6 class="text-secondary text-uppercase mb-3" style="font-size:0.75rem;letter-spacing:0.1em;">Items</h6>
                    <?php foreach ($items as $item): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2" style="border-bottom:1px solid var(--border-subtle);">
                        <div>
                            <strong><?= e($item['name']) ?></strong><br>
                            <small class="text-secondary">Qty: <?= (int)$item['quantity'] ?> × <?= formatMoney($item['price']) ?></small>
                        </div>
                        <span class="text-gold"><?= formatMoney($item['price'] * $item['quantity']) ?></span>
                    </div>
                    <?php endforeach; ?>

                    <p class="mt-3 mb-1"><strong>Shipping:</strong> <?= e(ucfirst($shippingMethod)) ?></p>
                    <p class="mb-3"><strong>Payment:</strong> <?= e(strtoupper($co['payment_method'] ?? 'cod')) ?></p>

                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="place_order">
                        <div class="d-flex gap-2 mt-4">
                            <a href="?step=3" class="btn btn-outline-gold">Back</a>
                            <button type="submit" class="btn btn-gold">Place Order</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- Summary Sidebar -->
            <div class="col-lg-4">
                <div class="order-summary" data-aos="fade-left">
                    <h5 class="text-gold mb-3">Summary</h5>
                    <div class="summary-row"><span>Subtotal</span><span><?= formatMoney($subtotal) ?></span></div>
                    <div class="summary-row"><span>Shipping</span><span><?= $shippingCost > 0 ? formatMoney($shippingCost) : 'Complimentary' ?></span></div>
                    <div class="summary-row"><span>Tax</span><span><?= formatMoney($tax) ?></span></div>
                    <?php if ($discount > 0): ?>
                    <div class="summary-row"><span>Discount</span><span class="text-success">-<?= formatMoney($discount) ?></span></div>
                    <?php endif; ?>
                    <div class="summary-row total"><span>Total</span><span><?= formatMoney($total) ?></span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function fillAddress(addr) {
    document.getElementById('full_name').value = addr.full_name || '';
    document.getElementById('phone').value = addr.phone || '';
    document.getElementById('country').value = addr.country || '';
    document.getElementById('city').value = addr.city || '';
    document.getElementById('address').value = addr.address_line1 || '';
    document.getElementById('postal_code').value = addr.postal_code || '';
}
</script>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

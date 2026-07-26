<?php
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request'], 405);
}

requireCsrf();

$productId = (int)($_POST['product_id'] ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));

if ($productId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid product.']);
}

$stmt = db()->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id = ? AND is_active = 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    jsonResponse(['success' => false, 'message' => 'Product not found.']);
}

if ($product['stock_quantity'] < $quantity) {
    jsonResponse(['success' => false, 'message' => 'Insufficient stock.']);
}

if (!isLoggedIn()) {
    // Guest cart in session
    if (!isset($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }
    $found = false;
    foreach ($_SESSION['guest_cart'] as &$item) {
        if ($item['product_id'] == $productId) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    if (!$found) {
        $_SESSION['guest_cart'][] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'price' => (float)$product['price']
        ];
    }
    jsonResponse(['success' => true, 'message' => e($product['name']) . ' added to bag.', 'cart_count' => getCartCount()]);
}

// Logged in - use DB cart
$userId = currentUserId();
$stmt = db()->prepare("SELECT id FROM carts WHERE user_id = ?");
$stmt->execute([$userId]);
$cart = $stmt->fetch();

if (!$cart) {
    $stmt = db()->prepare("INSERT INTO carts (user_id) VALUES (?)");
    $stmt->execute([$userId]);
    $cartId = (int)db()->lastInsertId();
} else {
    $cartId = (int)$cart['id'];
}

// Check existing item
$stmt = db()->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
$stmt->execute([$cartId, $productId]);
$existing = $stmt->fetch();

if ($existing) {
    $newQty = $existing['quantity'] + $quantity;
    $stmt = db()->prepare("UPDATE cart_items SET quantity = ?, price = ? WHERE id = ?");
    $stmt->execute([$newQty, $product['price'], $existing['id']]);
} else {
    $stmt = db()->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->execute([$cartId, $productId, $quantity, $product['price']]);
}

jsonResponse(['success' => true, 'message' => e($product['name']) . ' added to your bag.', 'cart_count' => getCartCount()]);

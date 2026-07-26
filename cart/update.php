<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
}
requireCsrf();
$itemId = (int)($_POST['item_id'] ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));

$stmt = db()->prepare("
    SELECT ci.id FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    WHERE ci.id = ? AND c.user_id = ?
");
$stmt->execute([$itemId, currentUserId()]);
if (!$stmt->fetch()) {
    jsonResponse(['success' => false, 'message' => 'Item not found.']);
}

$stmt = db()->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
$stmt->execute([$quantity, $itemId]);
jsonResponse(['success' => true]);

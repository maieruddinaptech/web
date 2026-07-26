<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
}
requireCsrf();
$itemId = (int)($_POST['item_id'] ?? 0);
$stmt = db()->prepare("
    DELETE ci FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    WHERE ci.id = ? AND c.user_id = ?
");
$stmt->execute([$itemId, currentUserId()]);
jsonResponse(['success' => true]);

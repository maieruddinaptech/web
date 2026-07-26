<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['success'=>false], 405);
if (!isLoggedIn()) jsonResponse(['success'=>false, 'login_required'=>true, 'message'=>'Login required']);
requireCsrf();
$pid = (int)($_POST['product_id'] ?? 0);
if ($pid <= 0) jsonResponse(['success'=>false, 'message'=>'Invalid product']);
try {
    $stmt = db()->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)");
    $stmt->execute([currentUserId(), $pid]);
    jsonResponse(['success'=>true, 'message'=>'Added to wishlist']);
} catch (Exception $e) {
    jsonResponse(['success'=>false, 'message'=>'Could not add']);
}

<?php
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

requireCsrf();
$email = strtolower(trim($_POST['email'] ?? ''));

if (!isValidEmail($email)) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.']);
}

try {
    $stmt = db()->prepare("SELECT id, is_active FROM newsletter_subscribers WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['is_active']) {
            jsonResponse(['success' => false, 'message' => 'You are already subscribed.']);
        }
        $stmt = db()->prepare("UPDATE newsletter_subscribers SET is_active = 1, unsubscribed_at = NULL, subscribed_at = NOW() WHERE id = ?");
        $stmt->execute([$existing['id']]);
    } else {
        $stmt = db()->prepare("INSERT INTO newsletter_subscribers (email) VALUES (?)");
        $stmt->execute([$email]);
    }
    jsonResponse(['success' => true, 'message' => 'Welcome to the Croulex private circle.']);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Subscription failed. Please try again.']);
}

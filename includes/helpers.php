<?php
/**
 * Croulex Helper Functions
 */

/**
 * Escape output for XSS prevention
 */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

/**
 * Format currency
 */
function formatMoney(float $amount): string {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

/**
 * Generate unique order number
 */
function generateOrderNumber(): string {
    return 'CRX-' . strtoupper(date('ymd')) . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Generate slug from string
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return $text ?: 'n-a';
}

/**
 * Get primary product image or placeholder
 */
function productImage(?string $path): string {
    if ($path && file_exists(UPLOADS_PATH . '/products/' . $path)) {
        return APP_URL . '/uploads/products/' . $path;
    }
    // Placeholder using a luxury-style gradient or online placeholder
    return 'https://placehold.co/600x600/1a1a1a/d4af37?text=Croulex';
}

/**
 * Avatar URL
 */
function avatarUrl(?string $avatar): string {
    if ($avatar && $avatar !== 'default-avatar.png' && file_exists(UPLOADS_PATH . '/profiles/' . $avatar)) {
        return APP_URL . '/uploads/profiles/' . $avatar;
    }
    return APP_URL . '/assets/images/default-avatar.png';
}

/**
 * Time ago helper
 */
function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', $time);
}

/**
 * Calculate discount percentage
 */
function discountPercent(float $price, ?float $compare): ?int {
    if ($compare && $compare > $price) {
        return (int) round((($compare - $price) / $compare) * 100);
    }
    return null;
}

/**
 * Get current user ID or null
 */
function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Check if current user is admin
 */
function isAdmin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

/**
 * Require login
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please login to continue.');
        redirect(APP_URL . '/auth/login.php');
    }
}

/**
 * Require admin
 */
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        setFlash('error', 'Access denied. Admin privileges required.');
        redirect(APP_URL . '/index.php');
    }
}

/**
 * JSON response helper
 */
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Validate email
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Sanitize phone
 */
function sanitizePhone(string $phone): string {
    return preg_replace('/[^0-9+\-\s()]/', '', $phone);
}

/**
 * Get cart count for header
 */
function getCartCount(): int {
    if (!isLoggedIn()) {
        return isset($_SESSION['guest_cart']) ? array_sum(array_column($_SESSION['guest_cart'], 'quantity')) : 0;
    }
    try {
        $stmt = db()->prepare("
            SELECT COALESCE(SUM(ci.quantity), 0) as total
            FROM cart_items ci
            JOIN carts c ON c.id = ci.cart_id
            WHERE c.user_id = ?
        ");
        $stmt->execute([currentUserId()]);
        return (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Get wishlist count
 */
function getWishlistCount(): int {
    if (!isLoggedIn()) return 0;
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM wishlists WHERE user_id = ?");
        $stmt->execute([currentUserId()]);
        return (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Log activity
 */
function logActivity(string $action, ?string $description = null, ?int $adminId = null): void {
    try {
        $stmt = db()->prepare("
            INSERT INTO activity_logs (user_id, admin_id, action, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            currentUserId(),
            $adminId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
        ]);
    } catch (Exception $e) {
        // Silent fail for logs
    }
}

/**
 * Star rating HTML
 */
function renderStars(float $rating, int $max = 5): string {
    $html = '<div class="star-rating">';
    for ($i = 1; $i <= $max; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="fas fa-star text-gold"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="fas fa-star-half-alt text-gold"></i>';
        } else {
            $html .= '<i class="far fa-star text-gold"></i>';
        }
    }
    $html .= '</div>';
    return $html;
}

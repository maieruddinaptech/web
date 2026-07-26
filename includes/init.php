<?php
/**
 * Croulex Bootstrap / Initialization
 */

// Start output buffering
ob_start();

// Load configuration
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Load helpers
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';

// Secure session start
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_name(SESSION_NAME);
    session_start();
}

// Session timeout check
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    // Logout on timeout
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['flash_message'] = ['type' => 'warning', 'text' => 'Your session has expired. Please login again.'];
}
$_SESSION['last_activity'] = time();

// Generate CSRF token if not exists
if (empty($_SESSION[CSRF_TOKEN_NAME])) {
    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
}

// Auto-login via remember me cookie
if (!isLoggedIn() && isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
    attemptRememberLogin();
}

// Flash message helper available globally
function setFlash(string $type, string $text): void {
    $_SESSION['flash_message'] = ['type' => $type, 'text' => $text];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

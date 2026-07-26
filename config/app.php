<?php
/**
 * Croulex Application Configuration
 */

// Environment
define('APP_ENV', 'development'); // development | production
define('APP_DEBUG', true);
define('APP_NAME', 'Croulex');
define('APP_TAGLINE', 'The Crown of Time');
define('APP_URL', 'http://localhost/croulex'); // Change to your local URL
define('APP_VERSION', '1.0.0');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// Session
define('SESSION_NAME', 'CROULEX_SESSION');
define('SESSION_LIFETIME', 7200); // 2 hours
define('SESSION_TIMEOUT', 1800); // 30 min inactivity

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_COST', 12); // bcrypt cost
define('REMEMBER_COOKIE_NAME', 'croulex_remember');
define('REMEMBER_COOKIE_DAYS', 30);

// Uploads
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp', 'gif']);

// Pagination
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 10);
define('REVIEWS_PER_PAGE', 10);

// Tax & Shipping (demo values)
define('TAX_RATE', 0.08); // 8%
define('SHIPPING_STANDARD', 25.00);
define('SHIPPING_EXPRESS', 55.00);
define('SHIPPING_OVERNIGHT', 95.00);
define('FREE_SHIPPING_THRESHOLD', 10000.00);

// Currency
define('CURRENCY_SYMBOL', '$');
define('CURRENCY_CODE', 'USD');

// Email (demo - configure for production)
define('MAIL_FROM', 'noreply@croulex.com');
define('MAIL_FROM_NAME', 'Croulex');
define('ADMIN_EMAIL', 'admin@croulex.com');

// Payment demo keys (never use real keys in code)
define('STRIPE_PUBLIC_KEY', 'pk_test_demo');
define('STRIPE_SECRET_KEY', 'sk_test_demo');
define('PAYPAL_CLIENT_ID', 'demo_client_id');
define('PAYPAL_MODE', 'sandbox');

// Timezone
date_default_timezone_set('UTC');

// Error reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

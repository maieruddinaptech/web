<?php
/**
 * Croulex Security Functions
 */

/**
 * Generate CSRF token field
 */
function csrfField(): string {
    $token = $_SESSION[CSRF_TOKEN_NAME] ?? '';
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e($token) . '">';
}

/**
 * Verify CSRF token
 */
function verifyCsrf(?string $token = null): bool {
    $token = $token ?? ($_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Require valid CSRF or die
 */
function requireCsrf(): void {
    if (!verifyCsrf()) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Invalid security token. Please refresh the page.'], 403);
        }
        setFlash('error', 'Invalid security token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/index.php');
    }
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Hash password
 */
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_COST]);
}

/**
 * Verify password
 */
function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/**
 * Clean input string
 */
function clean(string $input): string {
    $input = trim($input);
    $input = stripslashes($input);
    return $input;
}

/**
 * Validate uploaded image
 */
function validateImageUpload(array $file): array {
    $errors = [];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload failed. Error code: ' . $file['error'];
        return $errors;
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $errors[] = 'File too large. Maximum size is 5MB.';
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_IMAGE_TYPES)) {
        $errors[] = 'Invalid file type. Allowed: JPG, PNG, WEBP, GIF.';
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT)) {
        $errors[] = 'Invalid file extension.';
    }

    return $errors;
}

/**
 * Secure file name
 */
function secureFilename(string $original): string {
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    return bin2hex(random_bytes(16)) . '.' . $ext;
}

/**
 * Rate limiting simple (session based)
 */
function rateLimit(string $action, int $maxAttempts = 5, int $windowSeconds = 300): bool {
    $key = 'rate_' . $action;
    $now = time();

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'start' => $now];
    }

    if ($now - $_SESSION[$key]['start'] > $windowSeconds) {
        $_SESSION[$key] = ['count' => 0, 'start' => $now];
    }

    if ($_SESSION[$key]['count'] >= $maxAttempts) {
        return false;
    }

    $_SESSION[$key]['count']++;
    return true;
}

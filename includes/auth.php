<?php
/**
 * Croulex Authentication Functions
 */

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function loginUser(array $user, bool $remember = false): void {
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['is_admin'] = (bool) $user['is_admin'];
    $_SESSION['last_activity'] = time();

    // Update last login
    $stmt = db()->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);

    // Remember me
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $hashed = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', strtotime('+' . REMEMBER_COOKIE_DAYS . ' days'));

        $stmt = db()->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$hashed, $user['id']]);

        setcookie(
            REMEMBER_COOKIE_NAME,
            $user['id'] . ':' . $token,
            time() + (REMEMBER_COOKIE_DAYS * 86400),
            '/',
            '',
            isset($_SERVER['HTTPS']),
            true
        );
    }

    logActivity('login', 'User logged in');
}

function attemptRememberLogin(): void {
    $cookie = $_COOKIE[REMEMBER_COOKIE_NAME] ?? '';
    if (!$cookie || strpos($cookie, ':') === false) return;

    list($userId, $token) = explode(':', $cookie, 2);
    $userId = (int) $userId;
    if ($userId <= 0 || empty($token)) return;

    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1 AND remember_token IS NOT NULL");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user && hash_equals($user['remember_token'], hash('sha256', $token))) {
        loginUser($user, false); // Don't re-set cookie
    } else {
        // Invalid token - clear cookie
        setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
    }
}

function logoutUser(): void {
    if (isLoggedIn()) {
        // Clear remember token
        $stmt = db()->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([currentUserId()]);
        logActivity('logout', 'User logged out');
    }

    // Clear remember cookie
    setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');

    // Destroy session
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;

    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare("
            SELECT u.*, p.avatar, p.bio, p.date_of_birth, p.gender, p.preferred_currency, p.newsletter_subscribed
            FROM users u
            LEFT JOIN user_profiles p ON p.user_id = u.id
            WHERE u.id = ? AND u.is_active = 1
        ");
        $stmt->execute([currentUserId()]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function registerUser(array $data): array {
    $errors = [];

    // Validation
    if (empty($data['first_name']) || strlen($data['first_name']) < 2) {
        $errors[] = 'First name must be at least 2 characters.';
    }
    if (empty($data['last_name']) || strlen($data['last_name']) < 2) {
        $errors[] = 'Last name must be at least 2 characters.';
    }
    if (empty($data['email']) || !isValidEmail($data['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (empty($data['password']) || strlen($data['password']) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($data['password'] !== ($data['password_confirm'] ?? '')) {
        $errors[] = 'Passwords do not match.';
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    // Check existing email
    $stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([strtolower(trim($data['email']))]);
    if ($stmt->fetch()) {
        return ['success' => false, 'errors' => ['Email address is already registered.']];
    }

    try {
        db()->beginTransaction();

        $hashed = hashPassword($data['password']);
        $token = bin2hex(random_bytes(32));

        $stmt = db()->prepare("
            INSERT INTO users (email, password, first_name, last_name, phone, verification_token, email_verified_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            strtolower(trim($data['email'])),
            $hashed,
            clean($data['first_name']),
            clean($data['last_name']),
            sanitizePhone($data['phone'] ?? ''),
            $token
        ]);

        $userId = (int) db()->lastInsertId();

        // Create profile
        $stmt = db()->prepare("INSERT INTO user_profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);

        db()->commit();

        logActivity('register', 'New user registered: ' . $data['email']);

        return ['success' => true, 'user_id' => $userId];
    } catch (Exception $e) {
        db()->rollBack();
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'errors' => ['Registration failed. Please try again.']];
    }
}

function attemptLogin(string $email, string $password, bool $remember = false): array {
    if (!rateLimit('login', 8, 300)) {
        return ['success' => false, 'message' => 'Too many login attempts. Please wait 5 minutes.'];
    }

    $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !verifyPassword($password, $user['password'])) {
        return ['success' => false, 'message' => 'Incorrect email or password.'];
    }

    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Your account has been suspended. Contact support.'];
    }

    loginUser($user, $remember);
    return ['success' => true, 'user' => $user];
}

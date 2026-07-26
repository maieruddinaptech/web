<?php
require_once __DIR__ . '/../includes/init.php';
$pageTitle = 'Forgot Password | Croulex';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!isValidEmail($email)) {
        $error = 'Please enter a valid email.';
    } else {
        $stmt = db()->prepare("SELECT id FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $stmt = db()->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
            $stmt->execute([hash('sha256', $token), $expires, $user['id']]);
            // In production: send email with link APP_URL/auth/reset-password.php?token=TOKEN
            // For demo we show the link
            $resetLink = APP_URL . '/auth/reset-password.php?token=' . $token;
            $message = 'Password reset link generated (demo). Use: ' . $resetLink;
            logActivity('password_reset_request', 'Reset requested for ' . $email);
        } else {
            // Don't reveal if email exists
            $message = 'If that email exists, a reset link has been sent.';
        }
    }
}

require_once INCLUDES_PATH . '/header.php';
?>
<section class="auth-wrapper">
    <div class="container">
        <div class="auth-card glass-card" data-aos="fade-up">
            <div class="auth-logo">
                <span class="brand-crown"><i class="fas fa-crown"></i></span>
                <span class="brand-text">CROULEX</span>
            </div>
            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Enter your email to receive a reset link</p>
            <?php if ($error): ?><div class="alert alert-danger" style="background:rgba(231,76,60,0.15);color:#e74c3c;"><?= e($error) ?></div><?php endif; ?>
            <?php if ($message): ?><div class="alert alert-success" style="background:rgba(46,204,113,0.15);color:#2ecc71;"><?= e($message) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-gold w-100 mb-3">Send Reset Link</button>
            </form>
            <p class="text-center"><a href="<?= APP_URL ?>/auth/login.php" class="text-gold text-decoration-none">Back to Login</a></p>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

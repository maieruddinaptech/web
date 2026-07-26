<?php
require_once __DIR__ . '/../includes/init.php';
$pageTitle = 'Set New Password | Croulex';
$error = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    setFlash('error', 'Invalid reset link.');
    redirect(APP_URL . '/auth/forgot-password.php');
}

$hashed = hash('sha256', $token);
$stmt = db()->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW() AND is_active = 1");
$stmt->execute([$hashed]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Reset link is invalid or has expired.');
    redirect(APP_URL . '/auth/forgot-password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';
    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = db()->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
        $stmt->execute([hashPassword($password), $user['id']]);
        setFlash('success', 'Password updated successfully. Please login.');
        redirect(APP_URL . '/auth/login.php');
    }
}

require_once INCLUDES_PATH . '/header.php';
?>
<section class="auth-wrapper">
    <div class="container">
        <div class="auth-card glass-card" data-aos="fade-up">
            <h1 class="auth-title">New Password</h1>
            <p class="auth-subtitle">Choose a strong new password</p>
            <?php if ($error): ?><div class="alert alert-danger" style="background:rgba(231,76,60,0.15);color:#e74c3c;"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirm" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-gold w-100">Update Password</button>
            </form>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

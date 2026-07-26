<?php
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(APP_URL . '/user/dashboard.php');
}

$pageTitle = 'Login | Croulex';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $result = attemptLogin($email, $password, $remember);
    if ($result['success']) {
        setFlash('success', 'Welcome back, ' . ($result['user']['first_name'] ?? 'Client') . '.');
        $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/user/dashboard.php';
        unset($_SESSION['redirect_after_login']);
        redirect($redirect);
    } else {
        $error = $result['message'];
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
            <h1 class="auth-title">Welcome Back</h1>
            <p class="auth-subtitle">Sign in to your private account</p>

            <?php if ($error): ?>
                <div class="alert alert-danger border-0" style="background: rgba(231,76,60,0.15); color: #e74c3c;">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="your@email.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="••••••••">
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember" value="1">
                        <label class="form-check-label text-secondary" for="remember" style="font-size: 0.9rem;">Remember me</label>
                    </div>
                    <a href="<?= APP_URL ?>/auth/forgot-password.php" class="text-gold text-decoration-none" style="font-size: 0.9rem;">Forgot password?</a>
                </div>
                <button type="submit" class="btn btn-gold w-100 mb-3">Sign In</button>
            </form>

            <p class="text-center text-secondary mb-0" style="font-size: 0.9rem;">
                Don't have an account? <a href="<?= APP_URL ?>/auth/register.php" class="text-gold text-decoration-none">Create one</a>
            </p>
        </div>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

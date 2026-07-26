<?php
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(APP_URL . '/user/dashboard.php');
}

$pageTitle = 'Create Account | Croulex';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $result = registerUser([
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? ''
    ]);

    if ($result['success']) {
        // Auto login
        $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$result['user_id']]);
        $user = $stmt->fetch();
        loginUser($user, false);
        setFlash('success', 'Registration successful! Welcome to Croulex.');
        redirect(APP_URL . '/user/dashboard.php');
    } else {
        $errors = $result['errors'];
    }
}

require_once INCLUDES_PATH . '/header.php';
?>

<section class="auth-wrapper">
    <div class="container">
        <div class="auth-card glass-card" data-aos="fade-up" style="max-width: 520px;">
            <div class="auth-logo">
                <span class="brand-crown"><i class="fas fa-crown"></i></span>
                <span class="brand-text">CROULEX</span>
            </div>
            <h1 class="auth-title">Create Account</h1>
            <p class="auth-subtitle">Join the private circle of Croulex clients</p>

            <?php if ($errors): ?>
                <div class="alert alert-danger border-0" style="background: rgba(231,76,60,0.15); color: #e74c3c;">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrfField() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" required value="<?= e($_POST['first_name'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" required value="<?= e($_POST['last_name'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Phone (optional)</label>
                        <input type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required minlength="8" placeholder="Min. 8 characters">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="password_confirm" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-gold w-100 mt-4 mb-3">Create Account</button>
            </form>

            <p class="text-center text-secondary mb-0" style="font-size: 0.9rem;">
                Already have an account? <a href="<?= APP_URL ?>/auth/login.php" class="text-gold text-decoration-none">Sign in</a>
            </p>
        </div>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>

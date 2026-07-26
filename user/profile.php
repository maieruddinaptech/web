<?php
require_once __DIR__ . '/../includes/init.php';
requireLogin();
$pageTitle = 'My Profile | Croulex';
$user = getCurrentUser();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $first = clean($_POST['first_name'] ?? '');
        $last = clean($_POST['last_name'] ?? '');
        $phone = sanitizePhone($_POST['phone'] ?? '');
        if (strlen($first) < 2 || strlen($last) < 2) {
            $errors[] = 'Name fields are required.';
        } else {
            db()->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?")
                ->execute([$first, $last, $phone, currentUserId()]);
            $_SESSION['user_name'] = $first . ' ' . $last;
            $_SESSION['first_name'] = $first;
            setFlash('success', 'Profile updated successfully.');
            redirect(APP_URL . '/user/profile.php');
        }
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!verifyPassword($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            db()->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([hashPassword($new), currentUserId()]);
            setFlash('success', 'Password updated successfully.');
            logActivity('password_changed');
            redirect(APP_URL . '/user/profile.php');
        }
    }
}

$user = getCurrentUser(); // refresh
require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="dashboard-sidebar">
                    <a href="<?= APP_URL ?>/user/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="<?= APP_URL ?>/user/profile.php" class="nav-link active"><i class="fas fa-user me-2"></i>Profile</a>
                    <a href="<?= APP_URL ?>/user/orders.php" class="nav-link"><i class="fas fa-box me-2"></i>Orders</a>
                    <a href="<?= APP_URL ?>/user/wishlist.php" class="nav-link"><i class="fas fa-heart me-2"></i>Wishlist</a>
                    <a href="<?= APP_URL ?>/cart/index.php" class="nav-link"><i class="fas fa-shopping-bag me-2"></i>Bag</a>
                    <a href="<?= APP_URL ?>/auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </div>
            <div class="col-lg-9">
                <h1 class="section-title text-start mb-4">My Profile</h1>

                <?php if ($errors): ?>
                    <div class="alert alert-danger" style="background:rgba(231,76,60,0.15);color:#e74c3c;">
                        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <div class="glass-card mb-4">
                    <h5 class="text-gold mb-3">Personal Information</h5>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-control" value="<?= e($user['first_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-control" value="<?= e($user['last_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                                <small class="text-muted-luxury">Email cannot be changed</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gold mt-3">Save Changes</button>
                    </form>
                </div>

                <div class="glass-card">
                    <h5 class="text-gold mb-3">Change Password</h5>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="password">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="8">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gold mt-3">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

<?php
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/init.php';
}
$cartCount = getCartCount();
$wishlistCount = getWishlistCount();
$currentUser = getCurrentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Croulex - The Crown of Time. Discover the world's finest luxury timepieces.">
    <meta name="theme-color" content="#0a0a0a">
    <title><?= e($pageTitle ?? 'Croulex | The Crown of Time') ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- AOS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">

    <?php if (!empty($extraCss)): ?>
        <?= $extraCss ?>
    <?php endif; ?>
</head>
<body class="croulex-body">

    <!-- Top Announcement Bar -->
    <div class="announcement-bar">
        <div class="container">
            <span class="d-none d-md-inline">Complimentary shipping on orders over <?= formatMoney(FREE_SHIPPING_THRESHOLD) ?></span>
            <span class="mx-3 d-none d-md-inline">|</span>
            <span>Exclusive Private Client Services Available</span>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark croulex-nav sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?= APP_URL ?>/index.php">
                <span class="brand-crown"><i class="fas fa-crown"></i></span>
                <span class="brand-text">CROULEX</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= APP_URL ?>/index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Collections</a>
                        <ul class="dropdown-menu glass-dropdown">
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php">All Watches</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php?collection=Submariner">Submariner</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php?collection=Daytona">Daytona</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php?collection=GMT-Master">GMT-Master</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php?collection=Datejust">Datejust</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php?collection=Day-Date">Day-Date</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products/index.php?collection=Yacht-Master">Yacht-Master</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= APP_URL ?>/products/index.php">Boutique</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= APP_URL ?>/contact.php">Contact</a>
                    </li>
                </ul>

                <div class="nav-actions d-flex align-items-center gap-3">
                    <!-- Search -->
                    <button class="btn-nav-icon" data-bs-toggle="modal" data-bs-target="#searchModal" title="Search">
                        <i class="fas fa-search"></i>
                    </button>

                    <!-- Wishlist -->
                    <a href="<?= APP_URL ?>/user/wishlist.php" class="btn-nav-icon position-relative" title="Wishlist">
                        <i class="far fa-heart"></i>
                        <?php if ($wishlistCount > 0): ?>
                            <span class="badge-count"><?= $wishlistCount ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- Cart -->
                    <a href="<?= APP_URL ?>/cart/index.php" class="btn-nav-icon position-relative" title="Cart">
                        <i class="fas fa-shopping-bag"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="badge-count"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- Account -->
                    <?php if (isLoggedIn()): ?>
                        <div class="dropdown">
                            <a class="btn-nav-icon dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <i class="far fa-user"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end glass-dropdown">
                                <li class="dropdown-header text-gold"><?= e($currentUser['first_name'] ?? 'Account') ?></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/user/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/user/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/user/orders.php"><i class="fas fa-box me-2"></i>Orders</a></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/user/wishlist.php"><i class="fas fa-heart me-2"></i>Wishlist</a></li>
                                <?php if (isAdmin()): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-gold" href="<?= APP_URL ?>/admin/index.php"><i class="fas fa-shield-alt me-2"></i>Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= APP_URL ?>/auth/login.php" class="btn-nav-icon" title="Login">
                            <i class="far fa-user"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Search Modal -->
    <div class="modal fade" id="searchModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-modal">
                <div class="modal-body p-4">
                    <form action="<?= APP_URL ?>/products/index.php" method="GET" class="search-form">
                        <div class="input-group">
                            <input type="text" name="q" class="form-control search-input" placeholder="Search collections, models, references..." autofocus>
                            <button class="btn btn-gold" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <main class="main-content">

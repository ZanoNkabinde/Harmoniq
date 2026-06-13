<?php

/**
 * Harmoniq - Main Header Template (MySQLi)
 * 
 * Includes: Navigation, Back Button, Cart, Wishlist, Notifications
 * Included at the top of every page.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// Get cart count for logged-in users
// ============================================
$cart_count = 0;
$wishlist_count = 0;
$notification_count = 0;

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../config/database.php';

    // Cart count
    $cartResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS count FROM cart_items WHERE user_id = " . (int)$_SESSION['user_id']
    );
    if ($cartRow = mysqli_fetch_assoc($cartResult)) {
        $cart_count = $cartRow['count'];
    }

    // Wishlist count
    $wishResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS count FROM wishlist WHERE user_id = " . (int)$_SESSION['user_id']
    );
    if ($wishRow = mysqli_fetch_assoc($wishResult)) {
        $wishlist_count = $wishRow['count'];
    }

    // Unread notification count
    $notifResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS count FROM notifications WHERE user_id = " . (int)$_SESSION['user_id'] . " AND is_read = FALSE"
    );
    if ($notifRow = mysqli_fetch_assoc($notifResult)) {
        $notification_count = $notifRow['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Harmoniq - South Africa's Music Marketplace</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/harmoniq/assets/css/style.css">
</head>

<body>

    <!-- ============================================
         BACK BUTTON (appears on all pages except homepage)
         ============================================ -->
    <?php
    // Get current page name
    $current_page = basename($_SERVER['PHP_SELF']);
    // Don't show back button on homepage, login, or register
    $hide_back = in_array($current_page, ['index.php', 'login.php', 'register.php', 'forgot_password.php', 'reset_password.php']);
    ?>

    <?php if (!$hide_back): ?>
        <div class="container mt-2">
            <button onclick="goBack()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Back
            </button>
        </div>
    <?php endif; ?>

    <!-- ============================================
         NAVIGATION BAR
         ============================================ -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">

            <!-- Brand Logo -->
            <a class="navbar-brand fw-bold" href="/harmoniq/index.php">
                <i class="bi bi-music-note-beamed"></i> HARMONIQ
            </a>

            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="navbarNav">

                <!-- Left-side links -->
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>"
                            href="/harmoniq/index.php">
                            <i class="bi bi-house"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'browse.php' ? 'active' : '' ?>"
                            href="/harmoniq/listings/browse.php">
                            <i class="bi bi-search"></i> Browse
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/harmoniq/listings/bundles.php">
                            <i class="bi bi-box-seam"></i> Bundles
                        </a>
                    </li>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] != 'buyer'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/harmoniq/listings/create.php">
                                <i class="bi bi-plus-circle"></i> Sell Item
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- Right-side links (Icons + User Menu) -->
                <ul class="navbar-nav">

                    <?php if (isset($_SESSION['user_id'])): ?>

                        <!-- ============================================
                             WISHLIST ICON
                             ============================================ -->
                        <li class="nav-item me-2">
                            <a class="nav-link position-relative" href="/harmoniq/listings/wishlist.php"
                                title="Wishlist">
                                <i class="bi bi-heart"></i>
                                <?php if ($wishlist_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                        style="font-size: 0.6rem;">
                                        <?= $wishlist_count ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>

                        <!-- ============================================
                             CART ICON
                             ============================================ -->
                        <li class="nav-item me-2">
                            <a class="nav-link position-relative" href="/harmoniq/listings/cart.php"
                                title="Shopping Cart">
                                <i class="bi bi-cart"></i>
                                <?php if ($cart_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark"
                                        style="font-size: 0.6rem;">
                                        <?= $cart_count ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>

                        <!-- ============================================
                             NOTIFICATION BELL
                             ============================================ -->
                        <li class="nav-item me-2">
                            <a class="nav-link position-relative" href="/harmoniq/dashboard/notifications.php"
                                title="Notifications">
                                <i class="bi bi-bell"></i>
                                <?php if ($notification_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                        style="font-size: 0.6rem;">
                                        <?= $notification_count ?>
                                        <span class="visually-hidden">unread notifications</span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>

                        <!-- ============================================
                             USER DROPDOWN
                             ============================================ -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($_SESSION['full_name']) ?>

                                <!-- Admin Badge -->
                                <?php if (strpos($_SESSION['role'], 'admin') !== false || $_SESSION['role'] === 'super_admin'): ?>
                                    <span class="badge bg-warning text-dark">Admin</span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <!-- Admin Panel (admins only) -->
                                <?php if (strpos($_SESSION['role'], 'admin') !== false || $_SESSION['role'] === 'super_admin'): ?>
                                    <li>
                                        <a class="dropdown-item" href="/harmoniq/admin/index.php">
                                            <i class="bi bi-speedometer2"></i> Admin Panel
                                        </a>
                                    </li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                <?php endif; ?>

                                <!-- Dashboard -->
                                <li>
                                    <a class="dropdown-item" href="/harmoniq/dashboard/dashboard.php">
                                        <i class="bi bi-grid"></i> My Dashboard
                                    </a>
                                </li>

                                <!-- My Listings -->
                                <?php if ($_SESSION['role'] != 'buyer'): ?>
                                    <li>
                                        <a class="dropdown-item" href="/harmoniq/listings/my_listings.php">
                                            <i class="bi bi-music-note-list"></i> My Listings
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <!-- Wishlist -->
                                <li>
                                    <a class="dropdown-item" href="/harmoniq/listings/wishlist.php">
                                        <i class="bi bi-heart"></i> Wishlist
                                        <?php if ($wishlist_count > 0): ?>
                                            <span class="badge bg-danger float-end"><?= $wishlist_count ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>

                                <!-- Messages -->
                                <li>
                                    <a class="dropdown-item" href="/harmoniq/dashboard/messages.php">
                                        <i class="bi bi-chat-dots"></i> Messages
                                    </a>
                                </li>

                                <!-- Cart -->
                                <li>
                                    <a class="dropdown-item" href="/harmoniq/listings/cart.php">
                                        <i class="bi bi-cart"></i> Shopping Cart
                                        <?php if ($cart_count > 0): ?>
                                            <span class="badge bg-warning text-dark float-end"><?= $cart_count ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <!-- Logout -->
                                <li>
                                    <a class="dropdown-item" href="/harmoniq/auth/logout.php">
                                        <i class="bi bi-box-arrow-right"></i> Logout
                                    </a>
                                </li>
                            </ul>
                        </li>

                    <?php else: ?>
                        <!-- Not logged in -->
                        <li class="nav-item">
                            <a class="nav-link" href="/harmoniq/auth/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light btn-sm ms-2" href="/harmoniq/auth/register.php">
                                Register
                            </a>
                        </li>
                    <?php endif; ?>

                </ul>
            </div>
        </div>
    </nav>

    <!-- Main content container -->
    <main class="container py-4">

        <!-- Back Button Script -->
        <script>
            function goBack() {
                if (document.referrer && document.referrer.includes(window.location.host)) {
                    // If previous page was on same site, go back
                    window.history.back();
                } else {
                    // Otherwise go to homepage
                    window.location.href = '/harmoniq/index.php';
                }
            }
        </script>
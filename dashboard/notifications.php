<?php

/**
 * Harmoniq - Notifications Page (MySQLi)
 * 
 * Displays all notifications for the logged-in user.
 * Allows marking as read and filtering by type.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Ensure $conn is available (support different DB variable names from config)
if (!isset($conn)) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $conn = $mysqli;
    } elseif (isset($db) && $db instanceof mysqli) {
        $conn = $db;
    } elseif (isset($link) && $link instanceof mysqli) {
        $conn = $link;
    } elseif (defined('DB_HOST') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    }
}

if (!isset($conn) || !$conn) {
    // Unable to get DB connection
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Database connection not available.';
    exit;
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// Handle actions
// ============================================
if (isset($_GET['action'])) {

    // Mark single notification as read
    if ($_GET['action'] == 'read' && isset($_GET['id'])) {
        $notif_id = (int)$_GET['id'];
        $stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $notif_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Mark all as read
    if ($_GET['action'] == 'read_all') {
        $stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Delete a notification
    if ($_GET['action'] == 'delete' && isset($_GET['id'])) {
        $notif_id = (int)$_GET['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM notifications WHERE notification_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $notif_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Redirect to prevent resubmission
    header('Location: notifications.php');
    exit;
}

// ============================================
// Get filter
// ============================================
$filter = $_GET['filter'] ?? 'all';

// Build query
$sql = "SELECT * FROM notifications WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if ($filter == 'unread') {
    $sql .= " AND is_read = FALSE";
} elseif ($filter != 'all') {
    $sql .= " AND type = ?";
    $params[] = $filter;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC LIMIT 50";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$notificationsResult = mysqli_stmt_get_result($stmt);

// Count unread
$countStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS count FROM notifications WHERE user_id = ? AND is_read = FALSE"
);
mysqli_stmt_bind_param($countStmt, "i", $user_id);
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$unreadCount = mysqli_fetch_assoc($countResult)['count'];
mysqli_stmt_close($countStmt);

include '../includes/header.php';
?>

<div class="container py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><i class="bi bi-bell"></i> Notifications</h2>
            <p class="text-muted mb-0">
                <?= $unreadCount ?> unread notification(s)
            </p>
        </div>
        <div>
            <?php if ($unreadCount > 0): ?>
                <a href="notifications.php?action=read_all" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-check-all"></i> Mark All as Read
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Tabs -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $filter == 'all' ? 'active' : '' ?>" href="?filter=all">
                <i class="bi bi-inbox"></i> All
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $filter == 'unread' ? 'active' : '' ?>" href="?filter=unread">
                <i class="bi bi-envelope"></i> Unread
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $filter == 'order_confirmed' ? 'active' : '' ?>" href="?filter=order_confirmed">
                <i class="bi bi-cart-check"></i> Orders
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $filter == 'listing_approved' ? 'active' : '' ?>" href="?filter=listing_approved">
                <i class="bi bi-check-circle"></i> Listings
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $filter == 'system' ? 'active' : '' ?>" href="?filter=system">
                <i class="bi bi-gear"></i> System
            </a>
        </li>
    </ul>

    <!-- Notifications List -->
    <?php if (mysqli_num_rows($notificationsResult) == 0): ?>
        <div class="alert alert-info text-center py-5">
            <i class="bi bi-bell-slash display-1"></i>
            <h4>No notifications</h4>
            <p>You're all caught up! Notifications will appear here when you receive order updates, listing approvals, or other alerts.</p>
        </div>
    <?php else: ?>

        <?php while ($notif = mysqli_fetch_assoc($notificationsResult)): ?>
            <div class="card mb-2 <?= $notif['is_read'] ? 'bg-white' : 'bg-light border-primary' ?>">
                <div class="card-body py-3">
                    <div class="row align-items-center">

                        <!-- Icon -->
                        <div class="col-md-1 col-2 text-center">
                            <?php
                            // Choose icon based on notification type
                            $icon = 'bi-bell';
                            $iconColor = 'text-secondary';
                            switch ($notif['type']) {
                                case 'order_confirmed':
                                    $icon = 'bi-cart-check-fill';
                                    $iconColor = 'text-success';
                                    break;
                                case 'listing_approved':
                                    $icon = 'bi-check-circle-fill';
                                    $iconColor = 'text-success';
                                    break;
                                case 'listing_rejected':
                                    $icon = 'bi-x-circle-fill';
                                    $iconColor = 'text-danger';
                                    break;
                                case 'new_review':
                                    $icon = 'bi-star-fill';
                                    $iconColor = 'text-warning';
                                    break;
                                case 'report_update':
                                    $icon = 'bi-flag-fill';
                                    $iconColor = 'text-danger';
                                    break;
                            }
                            ?>
                            <i class="bi <?= $icon ?> <?= $iconColor ?> fs-4"></i>
                        </div>

                        <!-- Content -->
                        <div class="col-md-8 col-7">
                            <h6 class="mb-1 <?= $notif['is_read'] ? '' : 'fw-bold' ?>">
                                <?= htmlspecialchars($notif['title']) ?>
                            </h6>
                            <p class="mb-0 small text-muted">
                                <?= htmlspecialchars($notif['message']) ?>
                            </p>
                            <small class="text-muted">
                                <?= date('d M Y, H:i', strtotime($notif['created_at'])) ?>
                            </small>
                        </div>

                        <!-- Actions -->
                        <div class="col-md-3 col-3 text-end">
                            <?php if ($notif['related_link']): ?>
                                <a href="<?= htmlspecialchars($notif['related_link']) ?>"
                                    class="btn btn-sm btn-outline-primary mb-1">
                                    <i class="bi bi-arrow-right"></i> View
                                </a>
                            <?php endif; ?>

                            <?php if (!$notif['is_read']): ?>
                                <a href="notifications.php?action=read&id=<?= $notif['notification_id'] ?>"
                                    class="btn btn-sm btn-outline-success mb-1"
                                    title="Mark as read">
                                    <i class="bi bi-check"></i>
                                </a>
                            <?php endif; ?>

                            <a href="notifications.php?action=delete&id=<?= $notif['notification_id'] ?>"
                                class="btn btn-sm btn-outline-danger mb-1"
                                title="Delete"
                                onclick="return confirm('Delete this notification?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        <?php endwhile; ?>

    <?php endif; ?>

</div>

<?php
mysqli_stmt_close($stmt);
include '../includes/footer.php';
?>
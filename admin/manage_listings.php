<?php

/**
 * Harmoniq - Manage Listings (MySQLi)
 * 
 * Inventory admin can approve, reject, and manage all listings.
 * Accessible by: super_admin, inventory_admin
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Ensure database connection is available
if (!isset($conn)) {
    if (isset($db)) {
        $conn = $db;
    } elseif (isset($link)) {
        $conn = $link;
    } elseif (isset($connection)) {
        $conn = $connection;
    } elseif (defined('DB_HOST') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            die('Database connection failed: ' . mysqli_connect_error());
        }
    }
}

// ============================================
// SECURITY: Check admin permissions
// ============================================
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_role = $_SESSION['role'];
$can_manage = ($user_role == 'super_admin' || $user_role == 'inventory_admin');

if (!$can_manage) {
    header('Location: ../index.php');
    exit;
}

// ============================================
// HANDLE ACTIONS: Approve / Reject
// ============================================
$message = '';
$messageType = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $listing_id = (int)$_GET['id'];
    $action = $_GET['action'];
    $admin_id = $_SESSION['user_id'];

    if ($action == 'approve') {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE listings SET listing_status = 'approved', reviewed_by = ? WHERE listing_id = ?"
        );
        mysqli_stmt_bind_param($stmt, "ii", $admin_id, $listing_id);
        mysqli_stmt_execute($stmt);
        $message = 'Listing approved successfully!';
        $messageType = 'success';
        mysqli_stmt_close($stmt);
    } elseif ($action == 'reject') {
        $feedback = $_GET['feedback'] ?? 'Does not meet marketplace standards.';
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE listings SET listing_status = 'rejected', admin_feedback = ?, reviewed_by = ? WHERE listing_id = ?"
        );
        mysqli_stmt_bind_param($stmt, "sii", $feedback, $admin_id, $listing_id);
        mysqli_stmt_execute($stmt);
        $message = 'Listing rejected.';
        $messageType = 'warning';
        mysqli_stmt_close($stmt);
    }
}

// ============================================
// FETCH ALL LISTINGS
// ============================================
$status_filter = $_GET['status'] ?? 'all';

$sql = "SELECT l.*, u.full_name AS seller_name, c.name AS category_name
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        JOIN categories c ON l.category_id = c.category_id";

if ($status_filter != 'all') {
    $sql .= " WHERE l.listing_status = ?";
}

$sql .= " ORDER BY l.created_at DESC";

if ($status_filter != 'all') {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $status_filter);
    mysqli_stmt_execute($stmt);
    $listingsResult = mysqli_stmt_get_result($stmt);
} else {
    $listingsResult = mysqli_query($conn, $sql);
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <!-- Admin Sidebar -->
        <div class="col-lg-2 col-md-3 d-none d-md-block admin-sidebar">
            <h5 class="text-white px-3 mb-3">Admin Panel</h5>
            <nav class="nav flex-column">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a class="nav-link active" href="manage_listings.php">
                    <i class="bi bi-music-note-list"></i> Manage Listings
                </a>
                <?php if ($user_role == 'super_admin' || $user_role == 'user_admin'): ?>
                    <a class="nav-link" href="manage_users.php">
                        <i class="bi bi-people"></i> Manage Users
                    </a>
                <?php endif; ?>
                <?php if ($user_role == 'super_admin' || $user_role == 'transaction_admin'): ?>
                    <a class="nav-link" href="manage_transactions.php">
                        <i class="bi bi-credit-card"></i> Transactions
                    </a>
                <?php endif; ?>
                <hr class="border-secondary mx-2">
                <a class="nav-link" href="../index.php">
                    <i class="bi bi-house"></i> Back to Site
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="col-lg-10 col-md-9 col-sm-12">

            <h2 class="mb-1"><i class="bi bi-music-note-list"></i> Manage Listings</h2>
            <p class="text-muted mb-4">Approve or reject instrument listings</p>

            <!-- Message -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filter Tabs -->
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link <?= $status_filter == 'all' ? 'active' : '' ?>"
                        href="?status=all">All</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status_filter == 'pending' ? 'active' : '' ?>"
                        href="?status=pending">Pending</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status_filter == 'approved' ? 'active' : '' ?>"
                        href="?status=approved">Approved</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status_filter == 'rejected' ? 'active' : '' ?>"
                        href="?status=rejected">Rejected</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status_filter == 'sold' ? 'active' : '' ?>"
                        href="?status=sold">Sold</a>
                </li>
            </ul>

            <!-- Listings Table -->
            <?php if (mysqli_num_rows($listingsResult) == 0): ?>
                <div class="alert alert-info text-center py-4">
                    <p class="mb-0">No listings found with status: <strong><?= $status_filter ?></strong></p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover bg-white rounded shadow-sm">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Seller</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($listing = mysqli_fetch_assoc($listingsResult)): ?>
                                <tr>
                                    <td>#<?= $listing['listing_id'] ?></td>
                                    <td>
                                        <?php if (!empty($listing['image_path'])): ?>
                                            <img src="/harmoniq/<?= htmlspecialchars($listing['image_path']) ?>"
                                                width="40" height="40" style="object-fit: cover; border-radius: 5px;">
                                        <?php else: ?>
                                            <div class="img-placeholder" style="width: 40px; height: 40px; font-size: 1rem;"></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($listing['title']) ?></strong>
                                        <br><small class="text-muted"><?= htmlspecialchars($listing['brand']) ?> <?= htmlspecialchars($listing['model']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($listing['seller_name']) ?></td>
                                    <td><?= htmlspecialchars($listing['category_name']) ?></td>
                                    <td>R <?= number_format($listing['price'], 2) ?></td>
                                    <td>
                                        <span class="status-<?= $listing['listing_status'] ?>">
                                            <?= ucfirst($listing['listing_status']) ?>
                                        </span>
                                    </td>
                                    <td><small><?= date('d M Y', strtotime($listing['created_at'])) ?></small></td>
                                    <td>
                                        <?php if ($listing['listing_status'] == 'pending'): ?>
                                            <a href="?action=approve&id=<?= $listing['listing_id'] ?>"
                                                class="btn btn-sm btn-success mb-1">Approve</a>
                                            <button class="btn btn-sm btn-danger"
                                                onclick="rejectListing(<?= $listing['listing_id'] ?>)">Reject</button>
                                        <?php elseif ($listing['listing_status'] == 'rejected' && $listing['admin_feedback']): ?>
                                            <small class="text-danger"><?= htmlspecialchars($listing['admin_feedback']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Reject Modal Script -->
<script>
    function rejectListing(id) {
        const feedback = prompt('Reason for rejection:');
        if (feedback !== null) {
            window.location.href = '?action=reject&id=' + id + '&feedback=' + encodeURIComponent(feedback);
        }
    }
</script>

<?php include '../includes/footer.php'; ?>
<?php

/**
 * Harmoniq - My Listings Page (MySQLi)
 * 
 * Shows all listings created by the logged-in user.
 * Displays their status (pending, approved, rejected, sold).
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Block buyer-only accounts
if ($_SESSION['role'] == 'buyer') {
    header('Location: ../index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// Fetch user's listings
// ============================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT l.*, c.name AS category_name 
     FROM listings l
     JOIN categories c ON l.category_id = c.category_id
     WHERE l.seller_id = ?
     ORDER BY l.created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$listingsResult = mysqli_stmt_get_result($stmt);

// ============================================
// Count by status
// ============================================
$countStmt = mysqli_prepare(
    $conn,
    "SELECT listing_status, COUNT(*) AS count 
     FROM listings 
     WHERE seller_id = ? 
     GROUP BY listing_status"
);
mysqli_stmt_bind_param($countStmt, "i", $user_id);
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'sold' => 0];
while ($row = mysqli_fetch_assoc($countResult)) {
    $counts[$row['listing_status']] = $row['count'];
}

include '../includes/header.php';
?>

<div class="container py-4">

    <h2 class="mb-2"><i class="bi bi-music-note-list"></i> My Listings</h2>
    <p class="text-muted mb-4">Manage your instrument listings</p>

    <!-- Status Summary Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 col-sm-12 mb-2">
            <div class="card stat-card bg-white">
                <div class="card-body text-center">
                    <h5 class="text-warning"><?= $counts['pending'] ?></h5>
                    <small class="text-muted">Pending Approval</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-12 mb-2">
            <div class="card stat-card inventory bg-white">
                <div class="card-body text-center">
                    <h5 class="text-success"><?= $counts['approved'] ?></h5>
                    <small class="text-muted">Active Listings</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-12 mb-2">
            <div class="card stat-card users bg-white">
                <div class="card-body text-center">
                    <h5 class="text-danger"><?= $counts['rejected'] ?></h5>
                    <small class="text-muted">Rejected</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-12 mb-2">
            <div class="card stat-card transactions bg-white">
                <div class="card-body text-center">
                    <h5 class="text-secondary"><?= $counts['sold'] ?></h5>
                    <small class="text-muted">Sold</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Listings Table -->
    <?php if (mysqli_num_rows($listingsResult) == 0): ?>
        <div class="alert alert-info text-center py-4">
            <i class="bi bi-music-note display-1"></i>
            <h4>No listings yet</h4>
            <p>Start selling your instruments today!</p>
            <a href="create.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> List an Instrument
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover bg-white rounded shadow-sm">
                <thead class="table-light">
                    <tr>
                        <th>Image</th>
                        <th>Title</th>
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
                            <!-- Image -->
                            <td>
                                <?php if (!empty($listing['image_path'])): ?>
                                    <img src="/harmoniq/<?= htmlspecialchars($listing['image_path']) ?>"
                                        alt="" width="50" height="50" style="object-fit: cover; border-radius: 5px;">
                                <?php else: ?>
                                    <div class="img-placeholder" style="width: 50px; height: 50px; font-size: 1rem;"></div>
                                <?php endif; ?>
                            </td>

                            <!-- Title -->
                            <td>
                                <strong><?= htmlspecialchars($listing['title']) ?></strong>
                                <br><small class="text-muted"><?= htmlspecialchars($listing['brand']) ?> <?= htmlspecialchars($listing['model']) ?></small>
                            </td>

                            <!-- Category -->
                            <td><?= htmlspecialchars($listing['category_name']) ?></td>

                            <!-- Price -->
                            <td>R <?= number_format($listing['price'], 2) ?></td>

                            <!-- Status Badge -->
                            <td>
                                <span class="status-<?= $listing['listing_status'] ?>">
                                    <?= ucfirst($listing['listing_status']) ?>
                                </span>
                                <?php if ($listing['listing_status'] == 'rejected' && $listing['admin_feedback']): ?>
                                    <br><small class="text-danger"><?= htmlspecialchars($listing['admin_feedback']) ?></small>
                                <?php endif; ?>
                            </td>

                            <!-- Date -->
                            <td><small><?= date('d M Y', strtotime($listing['created_at'])) ?></small></td>

                            <!-- Actions -->
                            <td>
                                <?php if ($listing['listing_status'] == 'approved'): ?>
                                    <a href="details.php?id=<?= $listing['listing_id'] ?>"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</div>

<?php
mysqli_stmt_close($stmt);
mysqli_stmt_close($countStmt);
include '../includes/footer.php';
?>
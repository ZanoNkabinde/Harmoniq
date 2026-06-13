<?php

/**
 * Harmoniq - User Dashboard (MySQLi)
 * 
 * Overview of user's activity: listings, purchases, sales, reviews.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
$msg = $_GET['msg'] ?? '';
$msgType = $_GET['type'] ?? 'info';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . __DIR__ . '/../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// Fetch user stats
// ============================================

// Count active listings
$activeStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) FROM listings WHERE seller_id = ? AND listing_status = 'approved' AND is_sold = FALSE"
);
mysqli_stmt_bind_param($activeStmt, "i", $user_id);
mysqli_stmt_execute($activeStmt);
mysqli_stmt_bind_result($activeStmt, $activeListings);
mysqli_stmt_fetch($activeStmt);
mysqli_stmt_close($activeStmt);

// Count purchases (items bought)
$boughtStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) FROM transactions WHERE buyer_id = ? AND payment_status = 'completed'"
);
mysqli_stmt_bind_param($boughtStmt, "i", $user_id);
mysqli_stmt_execute($boughtStmt);
mysqli_stmt_bind_result($boughtStmt, $itemsBought);
mysqli_stmt_fetch($boughtStmt);
mysqli_stmt_close($boughtStmt);

// Count sales (items sold)
$soldStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) FROM transactions WHERE seller_id = ? AND payment_status = 'completed'"
);
mysqli_stmt_bind_param($soldStmt, "i", $user_id);
mysqli_stmt_execute($soldStmt);
mysqli_stmt_bind_result($soldStmt, $itemsSold);
mysqli_stmt_fetch($soldStmt);
mysqli_stmt_close($soldStmt);

// Average rating received
$ratingStmt = mysqli_prepare(
    $conn,
    "SELECT AVG(rating) FROM reviews WHERE reviewed_user_id = ?"
);
mysqli_stmt_bind_param($ratingStmt, "i", $user_id);
mysqli_stmt_execute($ratingStmt);
mysqli_stmt_bind_result($ratingStmt, $avgRating);
mysqli_stmt_fetch($ratingStmt);
mysqli_stmt_close($ratingStmt);

// Recent transactions
$transStmt = mysqli_prepare(
    $conn,
    "SELECT t.*, l.title AS listing_title, 
            CASE WHEN t.buyer_id = ? THEN 'Bought' ELSE 'Sold' END AS type,
            CASE WHEN t.buyer_id = ? THEN u_seller.full_name ELSE u_buyer.full_name END AS other_party
     FROM transactions t
     JOIN listings l ON t.listing_id = l.listing_id
     JOIN users u_seller ON t.seller_id = u_seller.user_id
     JOIN users u_buyer ON t.buyer_id = u_buyer.user_id
     WHERE t.buyer_id = ? OR t.seller_id = ?
     ORDER BY t.transaction_date DESC
     LIMIT 5"
);
mysqli_stmt_bind_param($transStmt, "iiii", $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($transStmt);
$transResult = mysqli_stmt_get_result($transStmt);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <h2 class="mb-1"><i class="bi bi-grid"></i> My Dashboard</h2>
    <?php if ($msg): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <p class="text-muted mb-4">Welcome back, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>!</p>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
            <div class="card stat-card bg-white h-100">
                <div class="card-body">
                    <h5 class="text-primary"><?= $activeListings ?></h5>
                    <small class="text-muted">Active Listings</small>
                    <br><a href="/harmoniq/listings/my_listings.php" class="btn btn-sm btn-outline-primary mt-2">View All</a>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
            <div class="card stat-card inventory bg-white h-100">
                <div class="card-body">
                    <h5 class="text-success"><?= $itemsSold ?></h5>
                    <small class="text-muted">Items Sold</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
            <div class="card stat-card users bg-white h-100">
                <div class="card-body">
                    <h5 class="text-info"><?= $itemsBought ?></h5>
                    <small class="text-muted">Items Purchased</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
            <div class="card stat-card transactions bg-white h-100">
                <div class="card-body">
                    <h5 class="star-rating">
                        <?= $avgRating ? number_format($avgRating, 1) . ' ★' : 'No ratings' ?>
                    </h5>
                    <small class="text-muted">Seller Rating</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-white">
                <div class="card-body">
                    <h5>Quick Actions</h5>
                    <a href="/harmoniq/listings/create.php" class="btn btn-primary me-2 mb-2">
                        <i class="bi bi-plus-circle"></i> List New Instrument
                    </a>
                    <a href="/harmoniq/listings/browse.php" class="btn btn-outline-primary me-2 mb-2">
                        <i class="bi bi-search"></i> Browse Instruments
                    </a>
                    <a href="/harmoniq/listings/my_listings.php" class="btn btn-outline-secondary mb-2">
                        <i class="bi bi-music-note-list"></i> Manage Listings
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card bg-white">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Transactions</h5>
        </div>
        <div class="card-body">
            <?php if (mysqli_num_rows($transResult) == 0): ?>
                <p class="text-muted text-center py-3">No transactions yet. Start buying or selling!</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Item</th>
                                <th>With</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($trans = mysqli_fetch_assoc($transResult)): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?= $trans['type'] == 'Bought' ? 'info' : 'success' ?>">
                                            <?= $trans['type'] ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($trans['listing_title']) ?></td>
                                    <td><?= htmlspecialchars($trans['other_party']) ?></td>
                                    <td>R <?= number_format($trans['agreed_price'], 2) ?></td>
                                    <td>
                                        <span class="status-<?= $trans['payment_status'] ?>">
                                            <?= ucfirst($trans['payment_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($trans['payment_status'] == 'completed'): ?>
                                            <a href="cancel_order.php?transaction_id=<?= $trans['transaction_id'] ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('Are you sure you want to cancel this order? The item will be re-listed.')">
                                                <i class="bi bi-x-circle"></i> Cancel
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?= date('d M Y', strtotime($trans['transaction_date'])) ?></small></td>
                                    <td>
                                        <?php if ($trans['payment_status'] == 'completed'): ?>
                                            <a href="cancel_order.php?transaction_id=<?= $trans['transaction_id'] ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('Cancel this order? The item will be re-listed for sale.')">
                                                Cancel
                                            </a>
                                        <?php else: ?>
                                            <small class="text-muted">—</small>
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

<?php
mysqli_stmt_close($transStmt);
include '../includes/footer.php';
?>
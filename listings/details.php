<?php

/**
 * Harmoniq - Listing Details Page (MySQLi)
 * 
 * Displays full details of a single instrument listing.
 * Includes seller info, reviews, and Buy Now button.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Get listing ID from URL
$listing_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Redirect if no valid ID
if ($listing_id <= 0) {
    header('Location: browse.php');
    exit;
}

// ============================================
// Fetch listing details with seller info
// ============================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT l.*, c.name AS category_name, u.full_name AS seller_name, 
            u.email AS seller_email, u.phone AS seller_phone, u.user_id AS seller_id,
            (SELECT AVG(rating) FROM reviews WHERE reviewed_user_id = u.user_id) AS avg_rating,
            (SELECT COUNT(*) FROM reviews WHERE reviewed_user_id = u.user_id) AS review_count
     FROM listings l
     JOIN categories c ON l.category_id = c.category_id
     JOIN users u ON l.seller_id = u.user_id
     WHERE l.listing_id = ? AND l.listing_status = 'approved'"
);
mysqli_stmt_bind_param($stmt, "i", $listing_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Check if listing exists
if (mysqli_num_rows($result) == 0) {
    // Listing not found or not approved
    include '../includes/header.php';
    echo '<div class="alert alert-warning text-center py-5">';
    echo '<i class="bi bi-exclamation-circle display-1"></i>';
    echo '<h4>Listing Not Found</h4>';
    echo '<p>This listing may have been removed or is pending approval.</p>';
    echo '<a href="browse.php" class="btn btn-primary">Browse Other Instruments</a>';
    echo '</div>';
    include '../includes/footer.php';
    exit;
}

$listing = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// ============================================
// Fetch seller's other listings
// ============================================
$otherStmt = mysqli_prepare(
    $conn,
    "SELECT listing_id, title, price, image_path, condition_status
     FROM listings 
     WHERE seller_id = ? AND listing_status = 'approved' AND listing_id != ? AND is_sold = FALSE
     LIMIT 4"
);
mysqli_stmt_bind_param($otherStmt, "ii", $listing['seller_id'], $listing_id);
mysqli_stmt_execute($otherStmt);
$otherResult = mysqli_stmt_get_result($otherStmt);

// ============================================
// Fetch reviews for this seller
// ============================================
$reviewStmt = mysqli_prepare(
    $conn,
    "SELECT r.*, u.full_name AS reviewer_name 
     FROM reviews r
     JOIN users u ON r.reviewer_id = u.user_id
     WHERE r.reviewed_user_id = ?
     ORDER BY r.created_at DESC
     LIMIT 5"
);
mysqli_stmt_bind_param($reviewStmt, "i", $listing['seller_id']);
mysqli_stmt_execute($reviewStmt);
$reviewsResult = mysqli_stmt_get_result($reviewStmt);

include '../includes/header.php';
?>

<div class="container py-4">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/harmoniq/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="browse.php">Browse</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($listing['title']) ?></li>
        </ol>
    </nav>

    <div class="row">

        <!-- ============================================
             LEFT COLUMN - Image
             ============================================ -->
        <div class="col-lg-6 col-md-6 col-sm-12 mb-4">
            <div class="card">
                <img src="/harmoniq/<?= htmlspecialchars($listing['image_path']) ?>"
                    class="card-img-top"
                    alt="<?= htmlspecialchars($listing['title']) ?>"
                    style="height: 400px; object-fit: cover;"
                    onerror="this.src='/harmoniq/assets/images/default-instrument.png'">
            </div>
        </div>

        <!-- ============================================
             RIGHT COLUMN - Details & Buy
             ============================================ -->
        <div class="col-lg-6 col-md-6 col-sm-12">

            <!-- Status & Condition Badges -->
            <div class="mb-2">
                <span class="badge bg-<?=
                                        $listing['condition_status'] == 'New' ? 'success' : ($listing['condition_status'] == 'Like New' ? 'primary' : 'info')
                                        ?> me-2">
                    <?= htmlspecialchars($listing['condition_status']) ?>
                </span>
                <span class="badge bg-secondary"><?= htmlspecialchars($listing['category_name']) ?></span>
            </div>

            <!-- Title & Price -->
            <h2 class="mb-1"><?= htmlspecialchars($listing['title']) ?></h2>
            <p class="text-muted">
                <?= htmlspecialchars($listing['brand']) ?>
                <?= htmlspecialchars($listing['model']) ?>
            </p>

            <!-- Price Display -->
            <h3 class="price-tag mb-4">R <?= number_format($listing['price'], 2) ?></h3>

            <!-- Description -->
            <h5>Description</h5>
            <p class="mb-4"><?= nl2br(htmlspecialchars($listing['description'] ?: 'No description provided.')) ?></p>

            <!-- Seller Info Card -->
            <div class="card bg-light mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person-circle"></i> Seller Information</h5>
                    <p class="mb-1"><strong><?= htmlspecialchars($listing['seller_name']) ?></strong></p>
                    <p class="mb-1 small text-muted">
                        <i class="bi bi-envelope"></i> <?= htmlspecialchars($listing['seller_email']) ?>
                    </p>

                    <!-- Message Seller Button -->
                    <a href="/harmoniq/dashboard/messages.php?user_id=<?= $listing['seller_id'] ?>&listing_id=<?= $listing['listing_id'] ?>"
                        class="btn btn-outline-primary btn-sm mt-2 w-100">
                        <i class="bi bi-chat-dots"></i> Message Seller
                    </a>

                    <!-- Report Seller Link -->
                    <a href="/harmoniq/reviews/report.php?user_id=<?= $listing['seller_id'] ?>&transaction_id=0"
                        class="btn btn-outline-danger btn-sm mt-2">
                        <i class="bi bi-flag"></i> Report Seller
                    </a>
                    <?php if ($listing['seller_phone']): ?>
                        <p class="mb-1 small text-muted">
                            <i class="bi bi-telephone"></i> <?= htmlspecialchars($listing['seller_phone']) ?>
                        </p>
                    <?php endif; ?>

                    <!-- Seller Rating -->
                    <?php if ($listing['avg_rating']): ?>
                        <p class="mb-0 small star-rating">
                            <?php
                            $rating = round($listing['avg_rating']);
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating ? '★' : '☆';
                            }
                            ?>
                            (<?= $listing['review_count'] ?> reviews)
                        </p>
                    <?php else: ?>
                        <p class="mb-0 small text-muted">No reviews yet</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pickup Location Card -->
            <?php if (!empty($listing['pickup_address'])): ?>
                <div class="card bg-light mb-3 border-primary">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-geo-alt-fill text-primary"></i> Pickup Location</h5>
                        <p class="mb-1"><strong>Address:</strong> <?= htmlspecialchars($listing['pickup_address']) ?></p>
                        <?php if (!empty($listing['pickup_city'])): ?>
                            <p class="mb-1"><strong>City:</strong> <?= htmlspecialchars($listing['pickup_city']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($listing['pickup_province'])): ?>
                            <p class="mb-0"><strong>Province:</strong> <?= htmlspecialchars($listing['pickup_province']) ?></p>
                        <?php endif; ?>
                        <small class="text-muted mt-2 d-block">
                            <i class="bi bi-info-circle"></i> This item must be collected from the seller at the above location.
                        </small>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Buy Buttons -->
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $listing['seller_id']): ?>

                <!-- Add to Cart Button -->
                <form method="post" action="cart.php?action=add&id=<?= $listing['listing_id'] ?>" class="mb-2">
                    <button type="submit" class="btn btn-outline-primary btn-lg w-100">
                        <i class="bi bi-cart-plus"></i> Add to Cart
                    </button>
                </form>

                <!-- Add to Wishlist Button -->
                <form method="post" action="wishlist.php?action=add&id=<?= $listing['listing_id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-lg w-100">
                        <i class="bi bi-heart"></i> Add to Wishlist
                    </button>
                </form>

                <!-- Buy Now Button -->
                <a href="/harmoniq/payment/checkout.php?listing_id=<?= $listing['listing_id'] ?>"
                    class="btn btn-success btn-lg w-100 mb-2">
                    <i class="bi bi-cart-check"></i> Buy Now - R <?= number_format($listing['price'], 2) ?>
                </a>

            <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $listing['seller_id']): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> This is your own listing.
                    <a href="my_listings.php" class="alert-link">Manage your listings</a>
                </div>
            <?php else: ?>
                <a href="/harmoniq/auth/login.php" class="btn btn-primary btn-lg w-100 mb-2">
                    <i class="bi bi-box-arrow-in-right"></i> Login to Purchase
                </a>
            <?php endif; ?>

        </div>
    </div>

    <!-- ============================================
         SELLER'S OTHER LISTINGS
         ============================================ -->
    <?php if (mysqli_num_rows($otherResult) > 0): ?>
        <hr class="my-4">
        <h4>More from this seller</h4>
        <div class="row">
            <?php while ($other = mysqli_fetch_assoc($otherResult)): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                    <div class="card h-100">
                        <img src="/harmoniq/<?= htmlspecialchars($other['image_path']) ?>"
                            class="card-img-top" alt="<?= htmlspecialchars($other['title']) ?>"
                            style="height: 130px; object-fit: cover;"
                            onerror="this.src='/harmoniq/assets/images/default-instrument.png'">
                        <div class="card-body p-2">
                            <h6 class="card-title small"><?= htmlspecialchars($other['title']) ?></h6>
                            <p class="price-tag small mb-0">R <?= number_format($other['price'], 2) ?></p>
                            <a href="details.php?id=<?= $other['listing_id'] ?>" class="stretched-link"></a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <!-- ============================================
         SELLER REVIEWS
         ============================================ -->
    <hr class="my-4">
    <h4>Seller Reviews</h4>
    <?php if (mysqli_num_rows($reviewsResult) == 0): ?>
        <p class="text-muted">No reviews yet for this seller.</p>
    <?php else: ?>
        <?php while ($review = mysqli_fetch_assoc($reviewsResult)): ?>
            <div class="card mb-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <strong><?= htmlspecialchars($review['reviewer_name']) ?></strong>
                        <span class="star-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?= $i <= $review['rating'] ? '★' : '☆' ?>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <?php if ($review['comment']): ?>
                        <p class="mb-0 mt-1 small"><?= htmlspecialchars($review['comment']) ?></p>
                    <?php endif; ?>
                    <small class="text-muted"><?= date('d M Y', strtotime($review['created_at'])) ?></small>
                </div>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>

</div>

<?php
mysqli_stmt_close($otherStmt);
mysqli_stmt_close($reviewStmt);
include '../includes/footer.php';
?>
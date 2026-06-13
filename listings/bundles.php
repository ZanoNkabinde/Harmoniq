<?php

/**
 * Harmoniq - Product Bundles Page (MySQLi)
 * 
 * Displays all available bundles/combo deals.
 * Sellers can create bundles of their own listings at a discounted price.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../includes/cart_functions.php';

// Ensure database connection variable is available
if (!isset($conn)) {
    if (isset($mysqli)) {
        $conn = $mysqli;
    } elseif (isset($db)) {
        $conn = $db;
    } elseif (isset($con)) {
        $conn = $con;
    } else {
        die('Database connection not established.');
    }
}

// ============================================
// Fetch all active bundles
// ============================================
$bundleQuery = "SELECT b.*, u.full_name AS seller_name,
                (SELECT SUM(l.price) FROM bundle_items bi JOIN listings l ON bi.listing_id = l.listing_id WHERE bi.bundle_id = b.bundle_id) AS original_price,
                (SELECT COUNT(*) FROM bundle_items WHERE bundle_id = b.bundle_id) AS item_count
                FROM bundles b
                JOIN users u ON b.seller_id = u.user_id
                WHERE b.is_active = TRUE
                ORDER BY b.created_at DESC";

$bundleResult = mysqli_query($conn, $bundleQuery);
$bundles = [];
while ($row = mysqli_fetch_assoc($bundleResult)) {
    $bundles[] = $row;
}

// ============================================
// Handle add bundle to cart
// ============================================
$msg = null;
$msgType = null;

if (isset($_GET['action']) && $_GET['action'] == 'add_bundle' && isset($_GET['id'])) {
    $bundle_id = (int)$_GET['id'];

    // Get all items in the bundle
    $itemsQuery = "SELECT listing_id FROM bundle_items WHERE bundle_id = $bundle_id";
    $itemsResult = mysqli_query($conn, $itemsQuery);

    $addedCount = 0;
    while ($item = mysqli_fetch_assoc($itemsResult)) {
        if (addToCart($_SESSION['user_id'], $item['listing_id'])) {
            $addedCount++;
        }
    }

    $msg = "$addedCount items from bundle added to cart!";
    $msgType = 'success';
}

include '../includes/header.php';
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><i class="bi bi-box-seam"></i> Product Bundles</h2>
            <p class="text-muted mb-0">Save money with combo deals from sellers</p>
        </div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="create_bundle.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Create Bundle
            </a>
        <?php endif; ?>
    </div>

    <!-- Message -->
    <?php if (isset($msg)): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($bundles)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="bi bi-box display-1"></i>
            <h4>No Bundles Available</h4>
            <p>Check back later for combo deals from sellers!</p>
            <a href="browse.php" class="btn btn-primary">Browse Individual Items</a>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($bundles as $bundle):
                // Calculate savings
                $savings = $bundle['original_price'] - $bundle['bundle_price'];
                $savingsPercent = $bundle['original_price'] > 0 ? round(($savings / $bundle['original_price']) * 100) : 0;
            ?>
                <div class="col-lg-4 col-md-6 col-sm-12 mb-4">
                    <div class="card h-100">

                        <!-- Savings Badge -->
                        <?php if ($savings > 0): ?>
                            <span class="badge bg-success badge-condition">
                                Save <?= $savingsPercent ?>%
                            </span>
                        <?php endif; ?>

                        <!-- Bundle Image -->
                        <?php if (!empty($bundle['image_path'])): ?>
                            <img src="/harmoniq/<?= htmlspecialchars($bundle['image_path']) ?>"
                                class="card-img-top" alt="<?= htmlspecialchars($bundle['title']) ?>">
                        <?php else: ?>
                            <div class="img-placeholder"></div>
                        <?php endif; ?>

                        <!-- Bundle Details -->
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($bundle['title']) ?></h5>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-person"></i> <?= htmlspecialchars($bundle['seller_name']) ?>
                            </p>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-box"></i> <?= $bundle['item_count'] ?> items included
                            </p>

                            <?php if (!empty($bundle['description'])): ?>
                                <p class="small"><?= nl2br(htmlspecialchars(substr($bundle['description'], 0, 100))) ?>...</p>
                            <?php endif; ?>

                            <!-- Price -->
                            <div class="mt-auto">
                                <?php if ($savings > 0): ?>
                                    <p class="text-muted mb-0" style="text-decoration: line-through;">
                                        R <?= number_format($bundle['original_price'], 2) ?>
                                    </p>
                                <?php endif; ?>
                                <p class="price-tag mb-2">R <?= number_format($bundle['bundle_price'], 2) ?></p>
                                <p class="text-success small">You save: R <?= number_format($savings, 2) ?></p>
                            </div>

                            <!-- Actions -->
                            <div class="d-grid gap-1">
                                <a href="bundle_details.php?id=<?= $bundle['bundle_id'] ?>"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i> View Details
                                </a>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $bundle['seller_id']): ?>
                                    <a href="bundles.php?action=add_bundle&id=<?= $bundle['bundle_id'] ?>"
                                        class="btn btn-success btn-sm">
                                        <i class="bi bi-cart-plus"></i> Add Bundle to Cart
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
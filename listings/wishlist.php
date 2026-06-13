<?php

/**
 * Harmoniq - Wishlist Page (MySQLi)
 * 
 * Displays all items saved to the user's wishlist.
 * Users can remove items or add them to cart.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../includes/cart_functions.php';

// Ensure $conn is available (map common connection variable names or attempt to create one)
if (!isset($conn)) {
    if (isset($mysqli)) {
        $conn = $mysqli;
    } elseif (isset($db)) {
        $conn = $db;
    } elseif (isset($db_conn)) {
        $conn = $db_conn;
    } elseif (defined('DB_HOST') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            die('Database connection failed: ' . mysqli_connect_error());
        }
    } else {
        die('Database connection not found.');
    }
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
$message = '';
$messageType = '';

if (isset($_GET['action'])) {

    // ADD TO WISHLIST
    if ($_GET['action'] == 'add' && isset($_GET['id'])) {
        $listing_id = (int)$_GET['id'];

        // Check if already in wishlist
        $checkStmt = mysqli_prepare(
            $conn,
            "SELECT wishlist_id FROM wishlist WHERE user_id = ? AND listing_id = ?"
        );
        mysqli_stmt_bind_param($checkStmt, "ii", $user_id, $listing_id);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_store_result($checkStmt);

        if (mysqli_stmt_num_rows($checkStmt) == 0) {
            // Add to wishlist
            $insertStmt = mysqli_prepare(
                $conn,
                "INSERT INTO wishlist (user_id, listing_id) VALUES (?, ?)"
            );
            mysqli_stmt_bind_param($insertStmt, "ii", $user_id, $listing_id);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
            $message = 'Item added to wishlist!';
            $messageType = 'success';
        } else {
            $message = 'Item is already in your wishlist.';
            $messageType = 'warning';
        }
        mysqli_stmt_close($checkStmt);

        header('Location: wishlist.php?msg=' . urlencode($message) . '&type=' . $messageType);
        exit;
    }
    // Add wishlist item to cart
    if ($_GET['action'] == 'add_to_cart' && isset($_GET['id'])) {
        $listing_id = (int)$_GET['id'];
        if (addToCart($user_id, $listing_id)) {
            $message = 'Item moved to cart!';
            $messageType = 'success';
        } else {
            $message = 'Item is already in your cart.';
            $messageType = 'warning';
        }
    }

    // Remove from wishlist
    if ($_GET['action'] == 'remove' && isset($_GET['id'])) {
        $listing_id = (int)$_GET['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM wishlist WHERE user_id = ? AND listing_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $listing_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $message = 'Item removed from wishlist.';
        $messageType = 'info';
    }

    // Clear entire wishlist
    if ($_GET['action'] == 'clear') {
        mysqli_query($conn, "DELETE FROM wishlist WHERE user_id = " . (int)$user_id);
        $message = 'Wishlist cleared.';
        $messageType = 'info';
    }

    // Redirect to prevent form resubmission
    if ($message) {
        header('Location: wishlist.php?msg=' . urlencode($message) . '&type=' . $messageType);
        exit;
    }
}

// Get messages from redirect
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}

// ============================================
// Fetch wishlist items
// ============================================
$sql = "SELECT w.*, l.title, l.price, l.image_path, l.condition_status,
               l.listing_status, l.is_sold, l.listing_id,
               u.full_name AS seller_name,
               c.name AS category_name,
               (SELECT COUNT(*) FROM cart_items WHERE user_id = ? AND listing_id = l.listing_id) AS in_cart
        FROM wishlist w
        JOIN listings l ON w.listing_id = l.listing_id
        JOIN users u ON l.seller_id = u.user_id
        JOIN categories c ON l.category_id = c.category_id
        WHERE w.user_id = ?
        ORDER BY w.added_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($stmt);
$wishlistResult = mysqli_stmt_get_result($stmt);

$wishlistItems = [];
while ($row = mysqli_fetch_assoc($wishlistResult)) {
    $wishlistItems[] = $row;
}
mysqli_stmt_close($stmt);

$wishlistCount = count($wishlistItems);

include '../includes/header.php';
?>

<div class="container py-4">

    <h2 class="mb-1"><i class="bi bi-heart"></i> My Wishlist</h2>
    <p class="text-muted mb-4"><?= $wishlistCount ?> item(s) saved for later</p>

    <!-- Message -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($wishlistCount == 0): ?>
        <!-- Empty Wishlist -->
        <div class="alert alert-info text-center py-5">
            <i class="bi bi-heartbreak display-1"></i>
            <h4>Your wishlist is empty</h4>
            <p>Save items you love and come back to them later.</p>
            <a href="browse.php" class="btn btn-primary btn-lg">
                <i class="bi bi-search"></i> Browse Instruments
            </a>
        </div>
    <?php else: ?>

        <!-- Wishlist Grid -->
        <div class="row">
            <?php foreach ($wishlistItems as $item): ?>
                <div class="col-lg-4 col-md-6 col-sm-12 mb-4">
                    <div class="card h-100 position-relative">

                        <!-- Status Badge -->
                        <?php if ($item['listing_status'] != 'approved' || $item['is_sold']): ?>
                            <span class="badge bg-secondary badge-condition">Unavailable</span>
                        <?php else: ?>
                            <span class="badge bg-<?= $item['condition_status'] == 'New' ? 'success' : 'info' ?> badge-condition">
                                <?= htmlspecialchars($item['condition_status']) ?>
                            </span>
                        <?php endif; ?>

                        <!-- Heart icon to remove -->
                        <a href="wishlist.php?action=remove&id=<?= $item['listing_id'] ?>"
                            class="position-absolute top-0 end-0 m-2 text-danger"
                            style="z-index: 10; font-size: 1.5rem;"
                            title="Remove from wishlist">
                            <i class="bi bi-heart-fill"></i>
                        </a>

                        <!-- Image -->
                        <?php if (!empty($item['image_path'])): ?>
                            <img src="/harmoniq/<?= htmlspecialchars($item['image_path']) ?>"
                                class="card-img-top"
                                alt="<?= htmlspecialchars($item['title']) ?>">
                        <?php else: ?>
                            <div class="img-placeholder"></div>
                        <?php endif; ?>

                        <!-- Details -->
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($item['title']) ?></h5>
                            <p class="text-muted small mb-1">
                                <?= htmlspecialchars($item['category_name']) ?>
                            </p>
                            <p class="text-muted small mb-1">
                                <i class="bi bi-person"></i> <?= htmlspecialchars($item['seller_name']) ?>
                            </p>
                            <p class="price-tag mt-auto">R <?= number_format($item['price'], 2) ?></p>

                            <!-- Status info -->
                            <?php if ($item['is_sold']): ?>
                                <p class="text-danger small mb-2"><i class="bi bi-x-circle"></i> Sold</p>
                            <?php elseif ($item['listing_status'] != 'approved'): ?>
                                <p class="text-warning small mb-2"><i class="bi bi-clock"></i> Pending</p>
                            <?php endif; ?>

                            <!-- Actions -->
                            <div class="d-grid gap-1">
                                <?php if ($item['listing_status'] == 'approved' && !$item['is_sold']): ?>
                                    <?php if ($item['in_cart'] > 0): ?>
                                        <a href="cart.php" class="btn btn-outline-success btn-sm">
                                            <i class="bi bi-check-circle"></i> In Cart - View
                                        </a>
                                    <?php else: ?>
                                        <a href="wishlist.php?action=add_to_cart&id=<?= $item['listing_id'] ?>"
                                            class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-cart-plus"></i> Add to Cart
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <a href="details.php?id=<?= $item['listing_id'] ?>"
                                    class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Clear Wishlist -->
        <div class="text-center mt-3">
            <a href="wishlist.php?action=clear" class="btn btn-outline-danger"
                onclick="return confirm('Remove ALL items from your wishlist?')">
                <i class="bi bi-trash"></i> Clear Wishlist
            </a>
        </div>

    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
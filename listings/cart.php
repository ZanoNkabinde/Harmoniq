<?php

/**
 * Harmoniq - Shopping Cart Page (MySQLi)
 * 
 * Displays all items in the user's cart with options to remove,
 * checkout individually, or checkout all items.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../includes/cart_functions.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// Handle actions: remove item, clear cart
// ============================================
$message = '';
$messageType = '';

if (isset($_GET['action'])) {
    // ADD TO CART
    if ($_GET['action'] == 'add' && isset($_GET['id'])) {
        $listing_id = (int)$_GET['id'];
        if (addToCart($user_id, $listing_id)) {
            $message = 'Item added to cart!';
            $messageType = 'success';
        } else {
            $message = 'Item is already in your cart or unavailable.';
            $messageType = 'warning';
        }
        header('Location: cart.php?msg=' . urlencode($message) . '&type=' . $messageType);
        exit;
    }
    // REMOVE FROM CART
    elseif ($_GET['action'] == 'remove' && isset($_GET['id'])) {
        $listing_id = (int)$_GET['id'];
        if (removeFromCart($user_id, $listing_id)) {
            $message = 'Item removed from cart.';
            $messageType = 'success';
        }
        header('Location: cart.php?msg=' . urlencode($message) . '&type=' . $messageType);
        exit;
    }
    // CLEAR CART
    elseif ($_GET['action'] == 'clear') {
        if (clearCart($user_id)) {
            $message = 'Cart cleared successfully.';
            $messageType = 'info';
        }
        header('Location: cart.php?msg=' . urlencode($message) . '&type=' . $messageType);
        exit;
    }
}

// Get messages from redirect
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}

// Get cart items
$cartItems = getCartItems($user_id);
$cartTotal = getCartTotal($user_id);
$cartCount = count($cartItems);

// Filter out unavailable items (sold or rejected since added to cart)
$availableItems = [];
$unavailableItems = [];
foreach ($cartItems as $item) {
    if ($item['listing_status'] == 'approved' && !$item['is_sold']) {
        $availableItems[] = $item;
    } else {
        $unavailableItems[] = $item;
    }
}

include '../includes/header.php';
?>

<div class="container py-4">

    <h2 class="mb-1"><i class="bi bi-cart"></i> Shopping Cart</h2>
    <p class="text-muted mb-4">
        <?= $cartCount ?> item(s) in your cart
        <?php if (count($unavailableItems) > 0): ?>
            <span class="text-danger">(<?= count($unavailableItems) ?> unavailable)</span>
        <?php endif; ?>
    </p>

    <!-- Message -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($cartCount == 0): ?>
        <!-- Empty Cart -->
        <div class="alert alert-info text-center py-5">
            <i class="bi bi-cart-x display-1"></i>
            <h4>Your cart is empty</h4>
            <p>Browse instruments and add items to your cart.</p>
            <a href="browse.php" class="btn btn-primary btn-lg">
                <i class="bi bi-search"></i> Browse Instruments
            </a>
        </div>
    <?php else: ?>

        <!-- Unavailable Items Warning -->
        <?php if (count($unavailableItems) > 0): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i>
                <strong><?= count($unavailableItems) ?> item(s)</strong> in your cart are no longer available and have been removed.
            </div>
            <?php
            // Auto-remove unavailable items
            foreach ($unavailableItems as $item) {
                removeFromCart($user_id, $item['listing_id']);
            }
            ?>
        <?php endif; ?>

        <!-- Cart Items -->
        <div class="row">
            <div class="col-lg-8">

                <?php foreach ($availableItems as $item): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">

                                <!-- Image -->
                                <div class="col-md-2 col-sm-3 text-center mb-2 mb-md-0">
                                    <?php if (!empty($item['image_path'])): ?>
                                        <img src="/harmoniq/<?= htmlspecialchars($item['image_path']) ?>"
                                            alt="<?= htmlspecialchars($item['title']) ?>"
                                            class="img-fluid rounded" style="max-height: 100px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="img-placeholder small" style="width: 100px; height: 100px;"></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Details -->
                                <div class="col-md-5 col-sm-6">
                                    <h5 class="mb-1">
                                        <a href="details.php?id=<?= $item['listing_id'] ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($item['title']) ?>
                                        </a>
                                    </h5>
                                    <p class="text-muted small mb-1">
                                        <?= htmlspecialchars($item['category_name']) ?> |
                                        <?= htmlspecialchars($item['condition_status']) ?>
                                    </p>
                                    <p class="text-muted small mb-0">
                                        Seller: <?= htmlspecialchars($item['seller_name']) ?>
                                    </p>
                                </div>

                                <!-- Price -->
                                <div class="col-md-2 col-sm-3 text-md-end">
                                    <span class="price-tag">R <?= number_format($item['price'], 2) ?></span>
                                </div>

                                <!-- Actions -->
                                <div class="col-md-3 col-sm-12 text-md-end mt-2 mt-md-0">
                                    <a href="details.php?id=<?= $item['listing_id'] ?>"
                                        class="btn btn-sm btn-outline-primary mb-1">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <a href="cart.php?action=remove&id=<?= $item['listing_id'] ?>"
                                        class="btn btn-sm btn-outline-danger mb-1"
                                        onclick="return confirm('Remove this item from your cart?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Cart Actions -->
                <div class="d-flex justify-content-between mt-3">
                    <a href="cart.php?action=clear" class="btn btn-outline-danger"
                        onclick="return confirm('Remove ALL items from your cart?')">
                        <i class="bi bi-trash"></i> Clear Cart
                    </a>
                    <a href="browse.php" class="btn btn-outline-primary">
                        <i class="bi bi-search"></i> Continue Shopping
                    </a>
                </div>

            </div>

            <!-- Cart Summary Sidebar -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 80px;">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Cart Summary</h5>
                    </div>
                    <div class="card-body">

                        <!-- Item Count -->
                        <div class="d-flex justify-content-between mb-2">
                            <span>Items:</span>
                            <span><?= count($availableItems) ?></span>
                        </div>

                        <!-- Shipping -->
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>R <?= number_format(count($availableItems) * 150.00, 2) ?></span>
                        </div>

                        <!-- Service Fee -->
                        <div class="d-flex justify-content-between mb-2">
                            <span>Service Fee (5%):</span>
                            <span>R <?= number_format($cartTotal * 0.05, 2) ?></span>
                        </div>

                        <hr>

                        <!-- Total -->
                        <?php
                        $shipping = count($availableItems) * 150.00;
                        $serviceFee = $cartTotal * 0.05;
                        $grandTotal = $cartTotal + $shipping + $serviceFee;
                        ?>
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                            <span>Total:</span>
                            <span class="price-tag">R <?= number_format($grandTotal, 2) ?></span>
                        </div>

                        <!-- Checkout Button -->
                        <a href="/harmoniq/payment/cart_checkout.php" class="btn btn-success w-100 btn-lg">
                            <i class="bi bi-lock-fill"></i> Checkout All Items
                        </a>

                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
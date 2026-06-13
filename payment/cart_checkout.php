<?php

/**
 * Harmoniq - Cart Checkout Page (MySQLi)
 * 
 * Checkout for all items in the cart.
 * Shows order summary, pickup details, and payment form.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../includes/cart_functions.php';

// Get database connection
global $conn;

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get cart items
$cartItems = getCartItems($user_id);

// Filter available items
$availableItems = [];
foreach ($cartItems as $item) {
    if ($item['listing_status'] == 'approved' && !$item['is_sold']) {
        $availableItems[] = $item;
    }
}

// Redirect if no items in cart
if (count($availableItems) == 0) {
    header('Location: ../listings/cart.php');
    exit;
}

// Calculate totals
$subtotal = 0;
foreach ($availableItems as $item) {
    $subtotal += $item['price'];
}
$shipping = count($availableItems) * 150.00;
$serviceFee = round($subtotal * 0.05, 2);
$grandTotal = $subtotal + $shipping + $serviceFee;

include '../includes/header.php';
?>

<div class="container py-4">

    <h2 class="mb-4"><i class="bi bi-credit-card"></i> Cart Checkout</h2>

    <div class="row">

        <!-- ============================================
             LEFT: Order Items & Pickup Info
             ============================================ -->
        <div class="col-lg-7 col-md-6 col-sm-12 mb-4">

            <!-- Items in Order -->
            <h5>Items in Your Order (<?= count($availableItems) ?>)</h5>
            <?php foreach ($availableItems as $item): ?>
                <div class="card mb-2">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <?php if (!empty($item['image_path'])): ?>
                                <img src="/harmoniq/<?= htmlspecialchars($item['image_path']) ?>"
                                    alt="" width="60" height="60" style="object-fit: cover; border-radius: 8px;">
                            <?php else: ?>
                                <div class="img-placeholder" style="width: 60px; height: 60px; font-size: 1.5rem;"></div>
                            <?php endif; ?>
                            <div class="ms-3 flex-grow-1">
                                <h6 class="mb-0"><?= htmlspecialchars($item['title']) ?></h6>
                                <small class="text-muted">Seller: <?= htmlspecialchars($item['seller_name']) ?></small>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold">R <?= number_format($item['price'], 2) ?></span>
                            </div>
                        </div>

                        <!-- Pickup info for this item -->
                        <?php
                        // Fetch pickup details
                        $pickupResult = mysqli_query(
                            $conn,
                            "SELECT pickup_address, pickup_city, pickup_province FROM listings WHERE listing_id = " . (int)$item['listing_id']
                        );
                        $pickup = mysqli_fetch_assoc($pickupResult);
                        ?>
                        <?php if (!empty($pickup['pickup_address'])): ?>
                            <div class="mt-2 p-2 bg-light rounded small">
                                <i class="bi bi-geo-alt text-primary"></i>
                                <strong>Pickup:</strong>
                                <?= htmlspecialchars($pickup['pickup_address']) ?>
                                <?= !empty($pickup['pickup_city']) ? ', ' . htmlspecialchars($pickup['pickup_city']) : '' ?>
                                <?= !empty($pickup['pickup_province']) ? ', ' . htmlspecialchars($pickup['pickup_province']) : '' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>

        <!-- ============================================
             RIGHT: Payment Summary & Card Form
             ============================================ -->
        <div class="col-lg-5 col-md-6 col-sm-12">

            <div class="card payment-card">
                <div class="payment-card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Harmoniq Pay</h5>
                    <small>Secure Payment Simulation</small>
                </div>
                <div class="card-body">

                    <!-- Order Summary -->
                    <h6>Order Summary</h6>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Subtotal (<?= count($availableItems) ?> items)</span>
                        <span>R <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Shipping</span>
                        <span>R <?= number_format($shipping, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Service Fee (5%)</span>
                        <span>R <?= number_format($serviceFee, 2) ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                        <span>Total</span>
                        <span class="price-tag">R <?= number_format($grandTotal, 2) ?></span>
                    </div>

                    <!-- Payment Form -->
                    <form method="post" action="process_cart.php" id="paymentForm">

                        <!-- Card Holder Name -->
                        <div class="mb-2">
                            <label class="form-label small">Cardholder Name</label>
                            <input type="text" class="form-control form-control-sm" name="card_holder"
                                required placeholder="Name on card"
                                value="<?= htmlspecialchars($_SESSION['full_name']) ?>">
                        </div>

                        <!-- Card Number -->
                        <div class="mb-2">
                            <label class="form-label small">Card Number</label>
                            <input type="text" class="form-control form-control-sm" name="card_number"
                                required placeholder="0000 0000 0000 0000"
                                maxlength="19"
                                oninput="formatCardNumber(this)">
                        </div>

                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small">Expiry</label>
                                <input type="text" class="form-control form-control-sm" name="expiry"
                                    required placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small">CVV</label>
                                <input type="text" class="form-control form-control-sm" name="cvv"
                                    required placeholder="123" maxlength="3">
                            </div>
                        </div>

                        <!-- Confirm Pickup Notice -->
                        <div class="alert alert-warning small mb-3">
                            <i class="bi bi-info-circle"></i>
                            By completing this payment, you agree to collect the item(s) from the seller(s) at the specified pickup locations.
                        </div>

                        <!-- Submit -->
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-lock-fill"></i> Pay R <?= number_format($grandTotal, 2) ?>
                        </button>

                        <a href="../listings/cart.php" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="bi bi-arrow-left"></i> Back to Cart
                        </a>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function formatCardNumber(input) {
        let value = input.value.replace(/\s/g, '').replace(/[^0-9]/g, '');
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i > 0 && i % 4 === 0) formatted += ' ';
            formatted += value[i];
        }
        input.value = formatted;
    }
</script>

<?php include '../includes/footer.php'; ?>
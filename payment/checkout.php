<?php

/**
 * Harmoniq - Payment Checkout Page (MySQLi)
 * 
 * Detailed payment simulation page.
 * Shows order summary and collects card details.
 * Mimics a real payment gateway experience.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Check database connection
if (!isset($conn) || !$conn) {
    die('Database connection error: ' . mysqli_connect_error());
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Get listing ID from URL
$listing_id = isset($_GET['listing_id']) ? (int)$_GET['listing_id'] : 0;

if ($listing_id <= 0) {
    header('Location: ../listings/browse.php');
    exit;
}

// ============================================
// Fetch listing details
// ============================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT l.*, c.name AS category_name, u.full_name AS seller_name
     FROM listings l
     JOIN categories c ON l.category_id = c.category_id
     JOIN users u ON l.seller_id = u.user_id
     WHERE l.listing_id = ? AND l.listing_status = 'approved' AND l.is_sold = FALSE"
);
mysqli_stmt_bind_param($stmt, "i", $listing_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Check if listing exists and is available
if (mysqli_num_rows($result) == 0) {
    include '../includes/header.php';
    echo '<div class="alert alert-warning text-center py-5">';
    echo '<h4>Listing Not Available</h4>';
    echo '<p>This item may have been sold or removed.</p>';
    echo '<a href="../listings/browse.php" class="btn btn-primary">Browse Other Items</a>';
    echo '</div>';
    include '../includes/footer.php';
    exit;
}

$listing = mysqli_fetch_assoc($result);

// Prevent buying your own item
if ($listing['seller_id'] == $_SESSION['user_id']) {
    header('Location: ../listings/details.php?id=' . $listing_id);
    exit;
}

mysqli_stmt_close($stmt);

// Calculate order summary
$subtotal = $listing['price'];
$shipping = 150.00; // Flat rate shipping
$serviceFee = round($subtotal * 0.05, 2); // 5% service fee
$total = $subtotal + $shipping + $serviceFee;

include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10 col-sm-12">

            <h2 class="mb-4"><i class="bi bi-credit-card"></i> Checkout</h2>

            <div class="row">

                <!-- ============================================
                     LEFT: Order Summary
                     ============================================ -->
                <div class="col-lg-5 col-md-5 col-sm-12 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Order Summary</h5>
                        </div>
                        <div class="card-body">

                            <!-- Item Details -->
                            <div class="d-flex mb-3">
                                <?php if (!empty($listing['image_path'])): ?>
                                    <img src="/harmoniq/<?= htmlspecialchars($listing['image_path']) ?>"
                                        alt="" width="80" height="80" style="object-fit: cover; border-radius: 8px;">
                                <?php else: ?>
                                    <div class="img-placeholder" style="width: 80px; height: 80px; font-size: 1.5rem;"></div>
                                <?php endif; ?>
                                <div class="ms-3">
                                    <h6><?= htmlspecialchars($listing['title']) ?></h6>
                                    <p class="text-muted small mb-0">
                                        <?= htmlspecialchars($listing['brand']) ?> <?= htmlspecialchars($listing['model']) ?>
                                    </p>
                                    <p class="text-muted small mb-0">
                                        Condition: <?= htmlspecialchars($listing['condition_status']) ?>
                                    </p>
                                    <p class="text-muted small mb-0">
                                        Seller: <?= htmlspecialchars($listing['seller_name']) ?>
                                    </p>
                                </div>
                            </div>

                            <hr>

                            <!-- Price Breakdown -->
                            <div class="d-flex justify-content-between mb-1">
                                <span>Item Price</span>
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
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>Total</span>
                                <span class="price-tag">R <?= number_format($total, 2) ?></span>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- ============================================
                     RIGHT: Payment Form
                     ============================================ -->
                <div class="col-lg-7 col-md-7 col-sm-12">
                    <div class="card payment-card">
                        <div class="payment-card-header">
                            <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Harmoniq Pay</h5>
                            <small>Secure Payment Simulation</small>
                        </div>
                        <div class="card-body">

                            <form method="post" action="process.php" id="paymentForm">
                                <!-- Hidden listing ID -->
                                <input type="hidden" name="listing_id" value="<?= $listing['listing_id'] ?>">
                                <input type="hidden" name="total" value="<?= $total ?>">

                                <!-- Card Holder Name -->
                                <div class="mb-3">
                                    <label class="form-label">Cardholder Name</label>
                                    <input type="text" class="form-control" name="card_holder"
                                        required placeholder="Name on card"
                                        value="<?= htmlspecialchars($_SESSION['full_name']) ?>">
                                </div>

                                <!-- Card Number -->
                                <div class="mb-3">
                                    <label class="form-label">Card Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-credit-card"></i></span>
                                        <input type="text" class="form-control" name="card_number"
                                            id="card_number" required
                                            placeholder="0000 0000 0000 0000"
                                            maxlength="19"
                                            oninput="formatCardNumber(this)">
                                    </div>
                                    <small class="text-muted">Enter a fake card number for simulation</small>
                                </div>

                                <div class="row">
                                    <!-- Expiry Date -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Expiry Date</label>
                                        <input type="text" class="form-control" name="expiry"
                                            required placeholder="MM/YY"
                                            maxlength="5"
                                            oninput="formatExpiry(this)">
                                    </div>

                                    <!-- CVV -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">CVV</label>
                                        <input type="text" class="form-control" name="cvv"
                                            required placeholder="123"
                                            maxlength="3"
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>

                                <!-- Payment Method Display -->
                                <div class="mb-3 p-3 bg-light rounded">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <span>Payment via <strong>Harmoniq Pay</strong> (Simulation)</span>
                                    </div>
                                    <small class="text-muted">No real payment will be processed.</small>
                                </div>

                                <!-- Submit -->
                                <button type="submit" class="btn btn-success btn-lg w-100">
                                    <i class="bi bi-lock-fill"></i> Pay R <?= number_format($total, 2) ?>
                                </button>

                                <!-- Cancel -->
                                <a href="../listings/details.php?id=<?= $listing['listing_id'] ?>"
                                    class="btn btn-outline-secondary w-100 mt-2">
                                    Cancel
                                </a>
                            </form>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Payment Form Scripts -->
<script>
    // Format card number with spaces every 4 digits
    function formatCardNumber(input) {
        let value = input.value.replace(/\s/g, '').replace(/[^0-9]/g, '');
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i > 0 && i % 4 === 0) {
                formatted += ' ';
            }
            formatted += value[i];
        }
        input.value = formatted;
    }

    // Format expiry date as MM/YY
    function formatExpiry(input) {
        let value = input.value.replace(/\//g, '').replace(/[^0-9]/g, '');
        if (value.length > 2) {
            value = value.substring(0, 2) + '/' + value.substring(2, 4);
        }
        input.value = value;
    }
</script>

<?php include '../includes/footer.php'; ?>
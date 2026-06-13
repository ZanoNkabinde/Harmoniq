<?php
/**
 * Harmoniq - Payment Confirmation Page (MySQLi)
 * 
 * Displays payment success with transaction details.
 * Provides option to leave a review.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Check if database connection exists
if (!isset($conn) || !$conn) {
    header('Location: ../index.php');
    exit;
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Get transaction ID from URL
$transaction_id = isset($_GET['transaction_id']) ? (int)$_GET['transaction_id'] : 0;
$payment_ref    = $_GET['ref'] ?? '';

if ($transaction_id <= 0) {
    header('Location: ../index.php');
    exit;
}

// ============================================
// Fetch transaction details
// ============================================
$stmt = mysqli_prepare($conn,
    "SELECT t.*, l.title AS listing_title, l.image_path,
            u_seller.full_name AS seller_name,
            u_buyer.full_name AS buyer_name
     FROM transactions t
     JOIN listings l ON t.listing_id = l.listing_id
     JOIN users u_seller ON t.seller_id = u_seller.user_id
     JOIN users u_buyer ON t.buyer_id = u_buyer.user_id
     WHERE t.transaction_id = ? AND t.buyer_id = ?"
);
mysqli_stmt_bind_param($stmt, "ii", $transaction_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    header('Location: ../index.php');
    exit;
}

$transaction = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-12 text-center">
            
            <!-- Success Icon -->
            <div class="mb-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 80px;"></i>
            </div>
            
            <h2>Payment Successful!</h2>
            <p class="text-muted mb-4">Your transaction has been completed successfully.</p>
            
            <!-- Transaction Details Card -->
            <div class="card text-start mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-receipt"></i> Transaction Receipt</h5>
                </div>
                <div class="card-body">
                    
                    <!-- Payment Reference -->
                    <div class="mb-3 p-3 bg-light rounded text-center">
                        <small class="text-muted">Payment Reference</small>
                        <h4 class="mb-0 text-success"><?= htmlspecialchars($transaction['payment_reference']) ?></h4>
                    </div>
                    
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted">Item</td>
                            <td class="text-end"><strong><?= htmlspecialchars($transaction['listing_title']) ?></strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Seller</td>
                            <td class="text-end"><?= htmlspecialchars($transaction['seller_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Buyer</td>
                            <td class="text-end"><?= htmlspecialchars($transaction['buyer_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Amount Paid</td>
                            <td class="text-end fw-bold fs-5 price-tag">R <?= number_format($transaction['agreed_price'], 2) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Payment Method</td>
                            <td class="text-end">Harmoniq Pay •••• <?= htmlspecialchars($transaction['card_last_four']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Date</td>
                            <td class="text-end"><?= date('d F Y, H:i', strtotime($transaction['transaction_date'])) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Status</td>
                            <td class="text-end">
                                <span class="badge bg-success"><?= ucfirst($transaction['payment_status']) ?></span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="d-grid gap-2">
                <a href="/harmoniq/reviews/leave_review.php?transaction_id=<?= $transaction['transaction_id'] ?>" 
                   class="btn btn-primary btn-lg">
                    <i class="bi bi-star"></i> Leave a Review
                </a>
                <a href="/harmoniq/listings/browse.php" class="btn btn-outline-primary">
                    <i class="bi bi-search"></i> Browse More Instruments
                </a>
                <a href="/harmoniq/dashboard/dashboard.php" class="btn btn-outline-secondary">
                    <i class="bi bi-grid"></i> Go to Dashboard
                </a>
            </div>
            
            <!-- Print Button -->
            <button onclick="window.print()" class="btn btn-link mt-3">
                <i class="bi bi-printer"></i> Print Receipt
            </button>
            
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
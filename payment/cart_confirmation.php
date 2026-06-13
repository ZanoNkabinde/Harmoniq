<?php

/**
 * Harmoniq - Cart Payment Confirmation (MySQLi)
 * 
 * Shows success message after cart checkout.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$paymentRef = $_GET['ref'] ?? 'Unknown';
$itemCount  = (int)($_GET['count'] ?? 0);

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-12 text-center">

            <!-- Success Icon -->
            <div class="mb-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 80px;"></i>
            </div>

            <h2>Order Confirmed!</h2>
            <p class="text-muted mb-4">
                Your order of <strong><?= $itemCount ?> item(s)</strong> has been placed successfully.
            </p>

            <div class="card text-start mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-receipt"></i> Order Details</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3 p-3 bg-light rounded text-center">
                        <small class="text-muted">Payment Reference</small>
                        <h4 class="mb-0 text-success"><?= htmlspecialchars($paymentRef) ?></h4>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Pickup Instructions:</strong> Please collect your items from the seller(s) at the pickup locations shown in the listing details. Contact the seller(s) to arrange collection times.
                    </div>

                    <p class="small text-muted">A notification has been sent to the seller(s). You can view your order details in your dashboard.</p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-grid gap-2">
                <a href="/harmoniq/dashboard/dashboard.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-grid"></i> Go to Dashboard
                </a>
                <a href="/harmoniq/listings/browse.php" class="btn btn-outline-primary">
                    <i class="bi bi-search"></i> Browse More Instruments
                </a>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<?php
/**
 * Harmoniq - Manage Transactions (MySQLi)
 * 
 * Transaction admin can view all transactions and payment details.
 * Accessible by: super_admin, transaction_admin
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Ensure the database connection variable is available
if (!isset($conn)) {
    if (isset($db)) {
        $conn = $db;
    } elseif (isset($mysqli)) {
        $conn = $mysqli;
    } elseif (isset($link)) {
        $conn = $link;
    } else {
        die('Database connection not established.');
    }
}

// Security check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_role = $_SESSION['role'];
$can_manage = ($user_role == 'super_admin' || $user_role == 'transaction_admin');

if (!$can_manage) {
    header('Location: ../index.php');
    exit;
}

// Fetch all transactions
$transResult = mysqli_query($conn,
    "SELECT t.*, l.title AS listing_title,
            u_buyer.full_name AS buyer_name,
            u_seller.full_name AS seller_name
     FROM transactions t
     JOIN listings l ON t.listing_id = l.listing_id
     JOIN users u_buyer ON t.buyer_id = u_buyer.user_id
     JOIN users u_seller ON t.seller_id = u_seller.user_id
     ORDER BY t.transaction_date DESC"
);

// Calculate total revenue
$revenueResult = mysqli_query($conn, "SELECT SUM(agreed_price) AS total FROM transactions WHERE payment_status = 'completed'");
$revenueData = mysqli_fetch_assoc($revenueResult);
$totalRevenue = $revenueData['total'] ?? 0;

// Count transactions
$countResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM transactions");
$transCount = mysqli_fetch_assoc($countResult)['count'];

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        
        <!-- Admin Sidebar -->
        <div class="col-lg-2 col-md-3 d-none d-md-block admin-sidebar">
            <h5 class="text-white px-3 mb-3">Admin Panel</h5>
            <nav class="nav flex-column">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <?php if ($user_role == 'super_admin' || $user_role == 'inventory_admin'): ?>
                <a class="nav-link" href="manage_listings.php">
                    <i class="bi bi-music-note-list"></i> Manage Listings
                </a>
                <?php endif; ?>
                <?php if ($user_role == 'super_admin' || $user_role == 'user_admin'): ?>
                <a class="nav-link" href="manage_users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
                <?php endif; ?>
                <a class="nav-link active" href="manage_transactions.php">
                    <i class="bi bi-credit-card"></i> Transactions
                </a>
                <hr class="border-secondary mx-2">
                <a class="nav-link" href="../index.php">
                    <i class="bi bi-house"></i> Back to Site
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-10 col-md-9 col-sm-12">
            
            <h2 class="mb-1"><i class="bi bi-credit-card"></i> Transactions</h2>
            <p class="text-muted mb-4">View all platform transactions</p>
            
            <!-- Stats -->
            <div class="row mb-4">
                <div class="col-md-4 mb-2">
                    <div class="card stat-card transactions bg-white">
                        <div class="card-body text-center">
                            <h3><?= $transCount ?></h3>
                            <p class="text-muted mb-0">Total Transactions</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="card stat-card inventory bg-white">
                        <div class="card-body text-center">
                            <h3>R <?= number_format($totalRevenue, 2) ?></h3>
                            <p class="text-muted mb-0">Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transactions Table -->
            <div class="table-responsive">
                <table class="table table-hover bg-white rounded shadow-sm">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Item</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Card</th>
                            <th>Status</th>
                            <th>Reference</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($trans = mysqli_fetch_assoc($transResult)): ?>
                            <tr>
                                <td>#<?= $trans['transaction_id'] ?></td>
                                <td><?= htmlspecialchars($trans['listing_title']) ?></td>
                                <td><?= htmlspecialchars($trans['buyer_name']) ?></td>
                                <td><?= htmlspecialchars($trans['seller_name']) ?></td>
                                <td>R <?= number_format($trans['agreed_price'], 2) ?></td>
                                <td><?= htmlspecialchars($trans['payment_method']) ?></td>
                                <td>•••• <?= htmlspecialchars($trans['card_last_four']) ?></td>
                                <td>
                                    <span class="status-<?= $trans['payment_status'] ?>">
                                        <?= ucfirst($trans['payment_status']) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($trans['payment_reference']) ?></small></td>
                                <td><small><?= date('d M Y', strtotime($trans['transaction_date'])) ?></small></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
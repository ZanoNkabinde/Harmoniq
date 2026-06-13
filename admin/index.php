<?php
/**
 * Harmoniq - Admin Dashboard (MySQLi)
 * 
 * Main admin panel landing page.
 * Shows overview stats and quick links.
 * Accessible by: super_admin, inventory_admin, user_admin, transaction_admin
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($conn)) {
    if (isset($connection)) {
        $conn = $connection;
    } elseif (isset($db)) {
        $conn = $db;
    } elseif (isset($mysqli)) {
        $conn = $mysqli;
    }
}

if (!isset($conn)) {
    die('Database connection not initialized.');
}

// ============================================
// SECURITY: Check if user is admin
// ============================================
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_role = $_SESSION['role'];
$is_admin = (strpos($user_role, 'admin') !== false || $user_role === 'super_admin');

if (!$is_admin) {
    // Not an admin - redirect to homepage
    header('Location: ../index.php');
    exit;
}

// ============================================
// Fetch dashboard stats
// ============================================

// Total users
$userCountResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM users");
$userCount = mysqli_fetch_assoc($userCountResult)['count'];

// Total listings
$listingCountResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM listings");
$listingCount = mysqli_fetch_assoc($listingCountResult)['count'];

// Pending listings (needs approval)
$pendingResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM listings WHERE listing_status = 'pending'");
$pendingCount = mysqli_fetch_assoc($pendingResult)['count'];

// Total transactions
$transCountResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM transactions WHERE payment_status = 'completed'");
$transCount = mysqli_fetch_assoc($transCountResult)['count'];

// Total revenue
$revenueResult = mysqli_query($conn, "SELECT SUM(agreed_price) AS total FROM transactions WHERE payment_status = 'completed'");
$revenueData = mysqli_fetch_assoc($revenueResult);
$totalRevenue = $revenueData['total'] ?? 0;

// Recent pending listings
$recentPending = mysqli_query($conn,
    "SELECT l.*, u.full_name AS seller_name, c.name AS category_name
     FROM listings l
     JOIN users u ON l.seller_id = u.user_id
     JOIN categories c ON l.category_id = c.category_id
     WHERE l.listing_status = 'pending'
     ORDER BY l.created_at DESC
     LIMIT 5"
);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        
        <!-- ============================================
             ADMIN SIDEBAR
             ============================================ -->
        <div class="col-lg-2 col-md-3 d-none d-md-block admin-sidebar">
            <h5 class="text-white px-3 mb-3">Admin Panel</h5>
            <nav class="nav flex-column">
                <a class="nav-link active" href="index.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                
                <?php if ($user_role == 'super_admin' || $user_role == 'inventory_admin'): ?>
                <a class="nav-link" href="manage_listings.php">
                    <i class="bi bi-music-note-list"></i> Manage Listings
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge bg-warning text-dark float-end"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                
                <?php if ($user_role == 'super_admin' || $user_role == 'user_admin'): ?>
                <a class="nav-link" href="manage_users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
                <?php endif; ?>
                
                <?php if ($user_role == 'super_admin' || $user_role == 'transaction_admin'): ?>
                <a class="nav-link" href="manage_transactions.php">
                    <i class="bi bi-credit-card"></i> Transactions
                </a>
                <?php endif; ?>
                
                <hr class="border-secondary mx-2">
                <a class="nav-link" href="../index.php">
                    <i class="bi bi-house"></i> Back to Site
                </a>
            </nav>
        </div>
        
        <!-- Mobile Admin Nav (visible only on small screens) -->
        <div class="col-12 d-md-none mb-3">
            <div class="btn-group w-100" role="group">
                <a href="index.php" class="btn btn-primary btn-sm">Dashboard</a>
                <?php if ($user_role == 'super_admin' || $user_role == 'inventory_admin'): ?>
                <a href="manage_listings.php" class="btn btn-outline-primary btn-sm">Listings</a>
                <?php endif; ?>
                <?php if ($user_role == 'super_admin' || $user_role == 'user_admin'): ?>
                <a href="manage_users.php" class="btn btn-outline-primary btn-sm">Users</a>
                <?php endif; ?>
                <?php if ($user_role == 'super_admin' || $user_role == 'transaction_admin'): ?>
                <a href="manage_transactions.php" class="btn btn-outline-primary btn-sm">Transactions</a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- ============================================
             MAIN CONTENT AREA
             ============================================ -->
        <div class="col-lg-10 col-md-9 col-sm-12">
            
            <h2 class="mb-1"><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
            <p class="text-muted mb-4">Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> 
                <span class="badge bg-info"><?= ucfirst(str_replace('_', ' ', $user_role)) ?></span>
            </p>
            
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                    <div class="card stat-card users bg-white h-100">
                        <div class="card-body">
                            <h3 class="text-danger"><?= $userCount ?></h3>
                            <p class="text-muted mb-0">Total Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                    <div class="card stat-card inventory bg-white h-100">
                        <div class="card-body">
                            <h3 class="text-success"><?= $listingCount ?></h3>
                            <p class="text-muted mb-0">Total Listings</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                    <div class="card stat-card transactions bg-white h-100">
                        <div class="card-body">
                            <h3 class="text-warning"><?= $pendingCount ?></h3>
                            <p class="text-muted mb-0">Pending Approval</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                    <div class="card stat-card bg-white h-100">
                        <div class="card-body">
                            <h3>R <?= number_format($totalRevenue, 2) ?></h3>
                            <p class="text-muted mb-0">Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pending Listings Alert -->
            <?php if ($pendingCount > 0): ?>
            <div class="alert alert-warning d-flex align-items-center mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div>
                    <strong><?= $pendingCount ?> listing(s)</strong> waiting for approval.
                    <a href="manage_listings.php" class="alert-link">Review them now</a>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Recent Pending Listings -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Pending Listings</h5>
                    <a href="manage_listings.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($recentPending) == 0): ?>
                        <p class="text-muted text-center py-3">No pending listings. All caught up!</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Seller</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($item = mysqli_fetch_assoc($recentPending)): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($item['title']) ?></td>
                                            <td><?= htmlspecialchars($item['seller_name']) ?></td>
                                            <td><?= htmlspecialchars($item['category_name']) ?></td>
                                            <td>R <?= number_format($item['price'], 2) ?></td>
                                            <td><small><?= date('d M Y', strtotime($item['created_at'])) ?></small></td>
                                            <td>
                                                <a href="manage_listings.php?action=approve&id=<?= $item['listing_id'] ?>" 
                                                   class="btn btn-sm btn-success">Approve</a>
                                                <a href="manage_listings.php?action=reject&id=<?= $item['listing_id'] ?>" 
                                                   class="btn btn-sm btn-danger">Reject</a>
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
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<?php
/**
 * Harmoniq - Manage Users (MySQLi)
 * 
 * User admin can view, deactivate, and manage user accounts.
 * Accessible by: super_admin, user_admin
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Ensure database connection variable is available
if (!isset($conn)) {
    $conn = $connection ?? $db ?? $link ?? $mysqli ?? null;
}

if (!isset($conn) || !$conn) {
    die('Database connection not found.');
}

// Security check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_role = $_SESSION['role'];
$can_manage = ($user_role == 'super_admin' || $user_role == 'user_admin');

if (!$can_manage) {
    header('Location: ../index.php');
    exit;
}

// ============================================
// HANDLE ACTIONS
// ============================================
$message = '';
$messageType = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $target_id = (int)$_GET['id'];
    
    // Prevent deactivating yourself
    if ($target_id == $_SESSION['user_id']) {
        $message = 'You cannot modify your own account.';
        $messageType = 'warning';
    } else {
        if ($_GET['action'] == 'deactivate') {
            mysqli_query($conn, "UPDATE users SET is_active = FALSE WHERE user_id = $target_id");
            $message = 'User deactivated successfully.';
            $messageType = 'warning';
        }
        elseif ($_GET['action'] == 'activate') {
            mysqli_query($conn, "UPDATE users SET is_active = TRUE WHERE user_id = $target_id");
            $message = 'User activated successfully.';
            $messageType = 'success';
        }
    }
}

// Fetch all users
$usersResult = mysqli_query($conn,
    "SELECT *, 
     (SELECT COUNT(*) FROM listings WHERE seller_id = users.user_id) AS listing_count,
     (SELECT COUNT(*) FROM transactions WHERE buyer_id = users.user_id AND payment_status = 'completed') AS purchase_count
     FROM users
     ORDER BY created_at DESC"
);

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
                <a class="nav-link active" href="manage_users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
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
        
        <!-- Main Content -->
        <div class="col-lg-10 col-md-9 col-sm-12">
            
            <h2 class="mb-1"><i class="bi bi-people"></i> Manage Users</h2>
            <p class="text-muted mb-4">View and manage user accounts</p>
            
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="table-responsive">
                <table class="table table-hover bg-white rounded shadow-sm">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Listings</th>
                            <th>Purchases</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = mysqli_fetch_assoc($usersResult)): ?>
                            <tr>
                                <td>#<?= $user['user_id'] ?></td>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        strpos($user['role'], 'admin') !== false || $user['role'] == 'super_admin' 
                                        ? 'warning text-dark' : 'secondary' 
                                    ?>">
                                        <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Deactivated</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $user['listing_count'] ?></td>
                                <td><?= $user['purchase_count'] ?></td>
                                <td><small><?= date('d M Y', strtotime($user['created_at'])) ?></small></td>
                                <td>
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <?php if ($user['is_active']): ?>
                                            <a href="?action=deactivate&id=<?= $user['user_id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Deactivate this user?')">
                                                Deactivate
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=activate&id=<?= $user['user_id'] ?>" 
                                               class="btn btn-sm btn-outline-success">
                                                Activate
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">You</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
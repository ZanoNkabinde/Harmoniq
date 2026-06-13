<?php

/**
 * Harmoniq - Report User Page (MySQLi)
 * 
 * Allows users to report other users for fraud, abuse, or other issues.
 * Users can search by name or select from recent transactions.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Ensure $conn is available. If the required file didn't set it, try a sane default
if (!isset($conn) || !$conn) {
    $conn = mysqli_connect('localhost', 'root', '', 'harmoniq');
    if (!$conn) {
        die('Database connection not available.');
    }
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// Handle user search by name
// ============================================
$searchResults = [];
$searchQuery = $_GET['search'] ?? '';

if (!empty($searchQuery)) {
    $searchStmt = mysqli_prepare(
        $conn,
        "SELECT user_id, full_name, email FROM users 
         WHERE full_name LIKE ? AND user_id != ? AND is_active = TRUE
         LIMIT 10"
    );
    $searchParam = "%$searchQuery%";
    mysqli_stmt_bind_param($searchStmt, "si", $searchParam, $user_id);
    mysqli_stmt_execute($searchStmt);
    $searchResult = mysqli_stmt_get_result($searchStmt);
    while ($row = mysqli_fetch_assoc($searchResult)) {
        $searchResults[] = $row;
    }
    mysqli_stmt_close($searchStmt);
}

// ============================================
// Get reported user from URL (if pre-selected)
// ============================================
$reported_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$transaction_id   = isset($_GET['transaction_id']) ? (int)$_GET['transaction_id'] : null;
$reportedUserName = '';

if ($reported_user_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT full_name FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $reported_user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $reportedUserName = $row['full_name'];
    }
    mysqli_stmt_close($stmt);
}

// ============================================
// Handle form submission
// ============================================
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reported_id  = (int)$_POST['reported_user_id'];
    $trans_id     = !empty($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
    $report_type  = $_POST['report_type'];
    $description  = trim($_POST['description']);

    // Validate
    if ($reported_id <= 0) {
        $error = 'Please select a user to report.';
    } elseif ($reported_id == $user_id) {
        $error = 'You cannot report yourself.';
    } elseif (empty($description) || strlen($description) < 10) {
        $error = 'Please provide a detailed description (at least 10 characters).';
    } else {
        // Check for duplicate report
        $checkStmt = mysqli_prepare(
            $conn,
            "SELECT report_id FROM reports 
             WHERE reporter_id = ? AND reported_user_id = ? AND status IN ('open', 'investigating')"
        );
        mysqli_stmt_bind_param($checkStmt, "ii", $user_id, $reported_id);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_store_result($checkStmt);

        if (mysqli_stmt_num_rows($checkStmt) > 0) {
            $error = 'You have already submitted a report against this user. It is being reviewed.';
        } else {
            // Insert report
            $insertStmt = mysqli_prepare(
                $conn,
                "INSERT INTO reports (reporter_id, reported_user_id, transaction_id, report_type, description, status) 
                 VALUES (?, ?, ?, ?, ?, 'open')"
            );
            mysqli_stmt_bind_param(
                $insertStmt,
                "iiiss",
                $user_id,
                $reported_id,
                $trans_id,
                $report_type,
                $description
            );

            if (mysqli_stmt_execute($insertStmt)) {
                $success = 'Your report has been submitted successfully. Our team will review it shortly.';

                // Notify admins
                $adminResult = mysqli_query(
                    $conn,
                    "SELECT user_id FROM users WHERE role IN ('super_admin', 'user_admin')"
                );
                while ($admin = mysqli_fetch_assoc($adminResult)) {
                    $notifStmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO notifications (user_id, title, message, type, related_link) 
                         VALUES (?, 'New Report Filed', ?, 'system', '/harmoniq/admin/manage_users.php')"
                    );
                    $notifMsg = "A new report has been filed. Type: $report_type";
                    mysqli_stmt_bind_param($notifStmt, "is", $admin['user_id'], $notifMsg);
                    mysqli_stmt_execute($notifStmt);
                    mysqli_stmt_close($notifStmt);
                }
            } else {
                $error = 'Failed to submit report. Please try again.';
            }
            mysqli_stmt_close($insertStmt);
        }
        mysqli_stmt_close($checkStmt);
    }
}

// ============================================
// Get user's recent transactions
// ============================================
$transactions = [];
$transStmt = mysqli_prepare(
    $conn,
    "SELECT t.transaction_id, t.seller_id, t.buyer_id, l.title AS listing_title,
            CASE WHEN t.buyer_id = ? THEN u_seller.full_name ELSE u_buyer.full_name END AS other_party,
            CASE WHEN t.buyer_id = ? THEN t.seller_id ELSE t.buyer_id END AS other_user_id
     FROM transactions t
     JOIN listings l ON t.listing_id = l.listing_id
     JOIN users u_seller ON t.seller_id = u_seller.user_id
     JOIN users u_buyer ON t.buyer_id = u_buyer.user_id
     WHERE (t.buyer_id = ? OR t.seller_id = ?) AND t.payment_status = 'completed'
     ORDER BY t.transaction_date DESC
     LIMIT 10"
);
mysqli_stmt_bind_param($transStmt, "iiii", $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($transStmt);
$transResult = mysqli_stmt_get_result($transStmt);
while ($row = mysqli_fetch_assoc($transResult)) {
    $transactions[] = $row;
}
mysqli_stmt_close($transStmt);

include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9 col-sm-12">

            <h2 class="mb-2"><i class="bi bi-flag"></i> Report a Problem</h2>
            <p class="text-muted mb-4">Report fraud, abuse, or issues with another user</p>

            <!-- Messages -->
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success text-center py-4">
                    <i class="bi bi-check-circle display-1"></i>
                    <h4>Report Submitted</h4>
                    <p><?= htmlspecialchars($success) ?></p>
                    <a href="../dashboard/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                </div>
            <?php else: ?>

                <!-- Report Form -->
                <form method="post" class="bg-white p-4 rounded shadow-sm border">

                    <!-- ============================================
                     SELECT WHO TO REPORT
                     ============================================ -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Who are you reporting? <span class="text-danger">*</span></label>

                        <!-- Search by Name -->
                        <div class="input-group mb-3">

                            <input type="text" class="form-control" id="userSearch" name="search"
                                placeholder="Type a name and click Search..."
                                value="<?= htmlspecialchars($searchQuery) ?>">
                            <button type="submit" class="btn btn-outline-primary" formmethod="get">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>

                        <!-- Search Results -->
                        <div id="searchResults" class="mb-3">
                            <?php if (!empty($searchResults)): ?>
                                <p class="small text-muted mb-2">Search results for "<?= htmlspecialchars($searchQuery) ?>":</p>
                                <?php foreach ($searchResults as $result): ?>
                                    <div class="form-check card p-2 mb-2">
                                        <input class="form-check-input" type="radio" name="reported_user_id"
                                            id="user<?= $result['user_id'] ?>"
                                            value="<?= $result['user_id'] ?>"
                                            <?= $reported_user_id == $result['user_id'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="user<?= $result['user_id'] ?>">
                                            <strong><?= htmlspecialchars($result['full_name']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($result['email']) ?></small>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php elseif (!empty($searchQuery)): ?>
                                <p class="text-muted small">No users found matching "<?= htmlspecialchars($searchQuery) ?>"</p>
                            <?php endif; ?>
                        </div>

                        <!-- Pre-selected user (from URL) -->
                        <?php if ($reported_user_id > 0 && $reportedUserName): ?>
                            <div class="form-check card p-2 mb-2 border-primary">
                                <input class="form-check-input" type="radio" name="reported_user_id"
                                    id="preselected" value="<?= $reported_user_id ?>" checked>
                                <label class="form-check-label" for="preselected">
                                    <strong><?= htmlspecialchars($reportedUserName) ?></strong>
                                    <br><small class="text-muted">Selected user</small>
                                </label>
                            </div>
                        <?php endif; ?>

                        <!-- Recent Transactions -->
                        <?php if (!empty($transactions)): ?>
                            <hr>
                            <p class="small text-muted mb-2">Or select from your recent transactions:</p>
                            <?php foreach ($transactions as $trans): ?>
                                <div class="form-check card p-2 mb-2">
                                    <input class="form-check-input" type="radio" name="reported_user_id"
                                        id="trans<?= $trans['transaction_id'] ?>"
                                        value="<?= $trans['other_user_id'] ?>"
                                        onchange="document.getElementById('transaction_id').value='<?= $trans['transaction_id'] ?>'">
                                    <label class="form-check-label" for="trans<?= $trans['transaction_id'] ?>">
                                        <strong><?= htmlspecialchars($trans['other_party']) ?></strong>
                                        <br><small class="text-muted">Transaction: <?= htmlspecialchars($trans['listing_title']) ?></small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Hidden transaction ID -->
                    <input type="hidden" name="transaction_id" id="transaction_id" value="<?= $transaction_id ?>">

                    <!-- Report Type -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Report Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="report_type" required>
                            <option value="">Select reason...</option>
                            <option value="fraud">Fraud / Scam</option>
                            <option value="abuse">Abuse / Harassment</option>
                            <option value="item_not_received">Item Not Received</option>
                            <option value="item_not_as_described">Item Not As Described</option>
                            <option value="fake_listing">Fake Listing</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="description" rows="5" required
                            placeholder="Please describe the issue in detail. Include dates, what happened, and any evidence you have..."></textarea>
                        <small class="text-muted">Minimum 10 characters. Be as detailed as possible.</small>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-danger btn-lg w-100">
                        <i class="bi bi-flag-fill"></i> Submit Report
                    </button>

                    <p class="text-muted small text-center mt-2 mb-0">
                        <i class="bi bi-shield-check"></i> All reports are confidential and reviewed by our team.
                    </p>
                </form>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
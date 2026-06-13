<?php
/**
 * Harmoniq - Leave Review Page (MySQLi)
 * 
 * Allows users to rate and review a transaction.
 * Both buyer and seller can review each other.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Ensure $conn is available (compatibility with different config variable names)
if (!isset($conn) || !$conn) {
    // Try alternative common variable names from config
    if (isset($link) && $link) {
        $conn = $link;
    } elseif (isset($mysqli) && $mysqli) {
        $conn = $mysqli;
    } elseif (isset($connection) && $connection) {
        $conn = $connection;
    } elseif (isset($db_host, $db_user, $db_pass, $db_name)) {
        $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    }

    if (!isset($conn) || !$conn) {
        // If still not set, stop with an error
        die('Database connection not found.');
    }
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$transaction_id = isset($_GET['transaction_id']) ? (int)$_GET['transaction_id'] : 0;

if ($transaction_id <= 0) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}

// ============================================
// Fetch transaction to verify user is involved
// ============================================
$stmt = mysqli_prepare($conn,
    "SELECT t.*, l.title AS listing_title
     FROM transactions t
     JOIN listings l ON t.listing_id = l.listing_id
     WHERE t.transaction_id = ? AND (t.buyer_id = ? OR t.seller_id = ?) AND t.payment_status = 'completed'"
);
mysqli_stmt_bind_param($stmt, "iii", $transaction_id, $user_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}

$transaction = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Determine who is being reviewed
$reviewed_user_id = ($user_id == $transaction['buyer_id']) 
    ? $transaction['seller_id'] 
    : $transaction['buyer_id'];

// Check if already reviewed
$checkStmt = mysqli_prepare($conn,
    "SELECT * FROM reviews WHERE transaction_id = ? AND reviewer_id = ?"
);
mysqli_stmt_bind_param($checkStmt, "ii", $transaction_id, $user_id);
mysqli_stmt_execute($checkStmt);
$checkResult = mysqli_stmt_get_result($checkStmt);

if (mysqli_num_rows($checkResult) > 0) {
    // Already reviewed - redirect to dashboard
    header('Location: ../dashboard/dashboard.php?msg=already_reviewed');
    exit;
}
mysqli_stmt_close($checkStmt);

// Get reviewed user's name
$userStmt = mysqli_prepare($conn, "SELECT full_name FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($userStmt, "i", $reviewed_user_id);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$reviewedUser = mysqli_fetch_assoc($userResult);
mysqli_stmt_close($userStmt);

// ============================================
// Process review submission
// ============================================
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating  = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5 stars.';
    } else {
        // Insert review
        $insertStmt = mysqli_prepare($conn,
            "INSERT INTO reviews (transaction_id, reviewer_id, reviewed_user_id, rating, comment) 
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($insertStmt, "iiiis", 
            $transaction_id, $user_id, $reviewed_user_id, $rating, $comment
        );
        
        if (mysqli_stmt_execute($insertStmt)) {
            $success = 'Your review has been submitted!';
        } else {
            $error = 'Failed to submit review. You may have already reviewed this transaction.';
        }
        mysqli_stmt_close($insertStmt);
    }
}

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-12">
            
            <h2 class="mb-2"><i class="bi bi-star"></i> Leave a Review</h2>
            <p class="text-muted mb-4">Transaction: <?= htmlspecialchars($transaction['listing_title']) ?></p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success text-center py-4">
                    <i class="bi bi-check-circle display-1"></i>
                    <h4><?= htmlspecialchars($success) ?></h4>
                    <a href="../dashboard/dashboard.php" class="btn btn-primary mt-2">Go to Dashboard</a>
                </div>
            <?php else: ?>
            
            <div class="card">
                <div class="card-body">
                    <p>You are reviewing: <strong><?= htmlspecialchars($reviewedUser['full_name']) ?></strong></p>
                    
                    <form method="post">
                        
                        <!-- Star Rating -->
                        <div class="mb-3 text-center">
                            <label class="form-label">Your Rating</label>
                            <div class="star-rating-input mb-2">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" 
                                           <?= $i == 5 ? 'required' : '' ?> style="display: none;">
                                    <label for="star<?= $i ?>" class="star-label" 
                                           style="font-size: 40px; cursor: pointer; color: #ddd;"
                                           onmouseover="highlightStars(<?= $i ?>)" 
                                           onmouseout="resetStars()"
                                           onclick="selectStars(<?= $i ?>)">
                                        ★
                                    </label>
                                <?php endfor; ?>
                            </div>
                            <small class="text-muted">Click a star to rate</small>
                            <input type="hidden" id="selectedRating" value="5">
                        </div>
                        
                        <!-- Comment -->
                        <div class="mb-3">
                            <label class="form-label">Comment (Optional)</label>
                            <textarea class="form-control" name="comment" rows="3" 
                                      placeholder="Share your experience with this transaction..."></textarea>
                        </div>
                        
                        <!-- Submit -->
                        <button type="submit" class="btn btn-primary w-100 btn-lg">
                            <i class="bi bi-send"></i> Submit Review
                        </button>
                    </form>
                </div>
            </div>
            
            <?php endif; ?>
            
        </div>
    </div>
</div>

<!-- Star Rating Script -->
<script>
function highlightStars(rating) {
    const labels = document.querySelectorAll('.star-label');
    labels.forEach((label, index) => {
        if (index >= (5 - rating)) {
            label.style.color = '#ffc107';
        } else {
            label.style.color = '#ddd';
        }
    });
}

function resetStars() {
    const selectedRating = document.getElementById('selectedRating').value;
    const labels = document.querySelectorAll('.star-label');
    labels.forEach((label, index) => {
        if (index >= (5 - selectedRating)) {
            label.style.color = '#ffc107';
        } else {
            label.style.color = '#ddd';
        }
    });
}

function selectStars(rating) {
    document.getElementById('selectedRating').value = rating;
    // Find the corresponding radio button and check it
    document.getElementById('star' + rating).checked = true;
    resetStars();
}

// Initialize stars on page load
document.addEventListener('DOMContentLoaded', function() {
    selectStars(5);
});
</script>

<?php include '../includes/footer.php'; ?>
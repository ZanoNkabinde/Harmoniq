<?php

/**
 * Harmoniq - Cancel Order Handler (MySQLi)
 * 
 * Allows buyer or seller to cancel a completed transaction.
 * Re-lists the item and notifies both parties.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Check database connection
if (!isset($conn) || !$conn) {
    header('Location: ../auth/login.php');
    exit;
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$transaction_id = isset($_GET['transaction_id']) ? (int)$_GET['transaction_id'] : 0;

if ($transaction_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

// ============================================
// Fetch transaction details
// ============================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT t.*, l.title AS listing_title, l.listing_id
     FROM transactions t
     JOIN listings l ON t.listing_id = l.listing_id
     WHERE t.transaction_id = ? AND (t.buyer_id = ? OR t.seller_id = ?) AND t.payment_status = 'completed'"
);
mysqli_stmt_bind_param($stmt, "iii", $transaction_id, $user_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    header('Location: dashboard.php?msg=Cannot cancel this order');
    exit;
}

$transaction = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// ============================================
// Cancel the order
// ============================================
$cancel_reason = "Cancelled by user";

// Update transaction status
$updateStmt = mysqli_prepare(
    $conn,
    "UPDATE transactions SET payment_status = 'cancelled', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = ? WHERE transaction_id = ?"
);
mysqli_stmt_bind_param($updateStmt, "isi", $user_id, $cancel_reason, $transaction_id);
mysqli_stmt_execute($updateStmt);
mysqli_stmt_close($updateStmt);

// Re-list the item (mark as available again)
$relistStmt = mysqli_prepare(
    $conn,
    "UPDATE listings SET is_sold = FALSE, listing_status = 'approved' WHERE listing_id = ?"
);
mysqli_stmt_bind_param($relistStmt, "i", $transaction['listing_id']);
mysqli_stmt_execute($relistStmt);
mysqli_stmt_close($relistStmt);

// Notify the other party
$other_user_id = ($user_id == $transaction['buyer_id']) ? $transaction['seller_id'] : $transaction['buyer_id'];
$otherParty = ($user_id == $transaction['buyer_id']) ? 'seller' : 'buyer';

$notifMsg = "Order #{$transaction_id} for '{$transaction['listing_title']}' has been cancelled by the $otherParty.";
$notifLink = '/harmoniq/dashboard/dashboard.php';
$notifTitle = 'Order Cancelled';

$notifStmt = mysqli_prepare(
    $conn,
    "INSERT INTO notifications (user_id, title, message, type, related_link) VALUES (?, ?, ?, 'system', ?)"
);
mysqli_stmt_bind_param($notifStmt, "isss", $other_user_id, $notifTitle, $notifMsg, $notifLink);
mysqli_stmt_execute($notifStmt);
mysqli_stmt_close($notifStmt);

// Redirect back with message
header('Location: dashboard.php?msg=Order+cancelled+successfully&type=warning');
exit;

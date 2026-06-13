<?php

/**
 * Harmoniq - Process Cart Payment (MySQLi)
 * 
 * Processes payment for ALL items in cart.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

if (!isset($conn)) {
    if (isset($connection)) {
        $conn = $connection;
    } elseif (isset($db_connection)) {
        $conn = $db_connection;
    } elseif (defined('DB_HOST') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            die('Database connection error: ' . mysqli_connect_error());
        }
    } else {
        die('Database connection not initialized.');
    }
}

require_once '../includes/cart_functions.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../listings/cart.php');
    exit;
}

// Get payment details
$cardHolder = trim($_POST['card_holder']);
$cardNumber = str_replace(' ', '', $_POST['card_number']);
$expiry     = $_POST['expiry'];
$cvv        = $_POST['cvv'];

// Basic validation
$errors = [];
if (strlen($cardNumber) !== 16 || !is_numeric($cardNumber)) {
    $errors[] = 'Invalid card number. Must be 16 digits.';
}
if (strlen($cvv) !== 3 || !is_numeric($cvv)) {
    $errors[] = 'Invalid CVV. Must be 3 digits.';
}
if (empty($cardHolder)) {
    $errors[] = 'Please enter the cardholder name.';
}

if (!empty($errors)) {
    $_SESSION['payment_errors'] = $errors;
    header('Location: cart_checkout.php');
    exit;
}

// ============================================
// Get cart items DIRECTLY (not via function, to avoid any issues)
// ============================================
$sql = "SELECT ci.listing_id, l.title, l.price, l.seller_id, l.listing_status, l.is_sold
        FROM cart_items ci
        JOIN listings l ON ci.listing_id = l.listing_id
        WHERE ci.user_id = ? AND l.listing_status = 'approved' AND l.is_sold = FALSE";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
}
mysqli_stmt_close($stmt);

// If no items, redirect back
if (count($items) == 0) {
    $_SESSION['payment_errors'] = ['No items in cart or items no longer available.'];
    header('Location: ../listings/cart.php');
    exit;
}

// ============================================
// Process each item
// ============================================
$cardLastFour = substr($cardNumber, -4);
$paymentRef = 'HAR-CART-' . strtoupper(uniqid()) . '-' . date('Ymd');

foreach ($items as $item) {

    // Insert transaction
    $transStmt = mysqli_prepare(
        $conn,
        "INSERT INTO transactions (listing_id, buyer_id, seller_id, agreed_price, card_last_four, card_holder_name, payment_method, payment_status, payment_reference) 
         VALUES (?, ?, ?, ?, ?, ?, 'harmoniq_pay', 'completed', ?)"
    );
    mysqli_stmt_bind_param(
        $transStmt,
        "iiidsss",
        $item['listing_id'],
        $user_id,
        $item['seller_id'],
        $item['price'],
        $cardLastFour,
        $cardHolder,
        $paymentRef
    );
    mysqli_stmt_execute($transStmt);
    $transaction_id = mysqli_insert_id($conn);
    mysqli_stmt_close($transStmt);

    // Mark listing as sold
    $updateStmt = mysqli_prepare(
        $conn,
        "UPDATE listings SET is_sold = TRUE, listing_status = 'sold' WHERE listing_id = ?"
    );
    mysqli_stmt_bind_param($updateStmt, "i", $item['listing_id']);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    // Notify seller
    $notifStmt = mysqli_prepare(
        $conn,
        "INSERT INTO notifications (user_id, title, message, type, related_link) 
         VALUES (?, 'Item Sold!', ?, 'order_confirmed', '/harmoniq/listings/my_listings.php')"
    );
    $notifMsg = "Your item '{$item['title']}' has been purchased! Reference: $paymentRef. The buyer will collect it at your pickup location.";
    mysqli_stmt_bind_param($notifStmt, "is", $item['seller_id'], $notifMsg);
    mysqli_stmt_execute($notifStmt);
    mysqli_stmt_close($notifStmt);
}

// Notify buyer
$notifStmt = mysqli_prepare(
    $conn,
    "INSERT INTO notifications (user_id, title, message, type, related_link) 
     VALUES (?, 'Order Confirmed!', ?, 'order_confirmed', '/harmoniq/dashboard/dashboard.php')"
);
$notifMsg = "Your order of " . count($items) . " item(s) has been confirmed! Reference: $paymentRef. Check the listing details for pickup locations.";
mysqli_stmt_bind_param($notifStmt, "is", $user_id, $notifMsg);
mysqli_stmt_execute($notifStmt);
mysqli_stmt_close($notifStmt);

// Clear cart
$clearStmt = mysqli_prepare($conn, "DELETE FROM cart_items WHERE user_id = ?");
mysqli_stmt_bind_param($clearStmt, "i", $user_id);
mysqli_stmt_execute($clearStmt);
mysqli_stmt_close($clearStmt);

// Redirect to confirmation
header('Location: cart_confirmation.php?ref=' . urlencode($paymentRef) . '&count=' . count($items));
exit;

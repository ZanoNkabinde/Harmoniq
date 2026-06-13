<?php
/**
 * Harmoniq - Payment Processing (MySQLi)
 * 
 * Simulates payment processing.
 * Validates card details (simulated) and records transaction.
 * Redirects to confirmation page on success.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../listings/browse.php');
    exit;
}

// Get form data
$listing_id   = (int)$_POST['listing_id'];
$total        = (float)$_POST['total'];
$cardHolder   = trim($_POST['card_holder']);
$cardNumber   = str_replace(' ', '', $_POST['card_number']); // Remove spaces
$expiry       = $_POST['expiry'];
$cvv          = $_POST['cvv'];
$buyer_id     = $_SESSION['user_id'];

// ============================================
// SIMULATED CARD VALIDATION
// In a real app, this would connect to a payment gateway
// ============================================

$errors = [];

// Validate card holder name
if (empty($cardHolder) || strlen($cardHolder) < 3) {
    $errors[] = 'Invalid cardholder name.';
}

// Validate card number (must be 16 digits for simulation)
if (strlen($cardNumber) !== 16 || !is_numeric($cardNumber)) {
    $errors[] = 'Invalid card number. Must be 16 digits.';
}

// Validate expiry (must be MM/YY format and not expired)
if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
    $errors[] = 'Invalid expiry date format. Use MM/YY.';
} else {
    // Check if card is expired
    list($month, $year) = explode('/', $expiry);
    $expiryDate = \DateTime::createFromFormat('my', $month . $year);
    $now = new \DateTime();
    if ($expiryDate < $now) {
        $errors[] = 'Card has expired.';
    }
}

// Validate CVV (must be 3 digits)
if (strlen($cvv) !== 3 || !is_numeric($cvv)) {
    $errors[] = 'Invalid CVV. Must be 3 digits.';
}

// ============================================
// If validation fails, redirect back with errors
// ============================================
if (!empty($errors)) {
    $_SESSION['payment_errors'] = $errors;
    header('Location: checkout.php?listing_id=' . $listing_id);
    exit;
}

// ============================================
// Fetch listing to verify it's still available
// ============================================
$stmt = mysqli_prepare($conn,
    "SELECT * FROM listings WHERE listing_id = ? AND is_sold = FALSE AND listing_status = 'approved'"
);
mysqli_stmt_bind_param($stmt, "i", $listing_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    // Listing no longer available
    $_SESSION['payment_errors'] = ['This listing is no longer available.'];
    header('Location: ../listings/browse.php');
    exit;
}

$listing = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Prevent buying own item
if ($listing['seller_id'] == $buyer_id) {
    header('Location: ../listings/details.php?id=' . $listing_id);
    exit;
}

// ============================================
// SIMULATE PAYMENT PROCESSING
// ============================================

// Simulate a small chance of payment failure (5% - realistic for demo)
$paymentSuccess = true; // Set to false to simulate failure
// Uncomment below to simulate random failures:
// $paymentSuccess = (rand(1, 100) > 5);

if ($paymentSuccess) {
    
    // Generate unique payment reference
    $paymentRef = 'HAR-' . strtoupper(uniqid()) . '-' . date('Ymd');
    
    // Get last 4 digits of card
    $cardLastFour = substr($cardNumber, -4);
    
    // ============================================
    // Record transaction in database
    // ============================================
    $stmt = mysqli_prepare($conn,
        "INSERT INTO transactions (listing_id, buyer_id, seller_id, agreed_price, card_last_four, card_holder_name, payment_method, payment_status, payment_reference) 
         VALUES (?, ?, ?, ?, ?, ?, 'harmoniq_pay', 'completed', ?)"
    );
    mysqli_stmt_bind_param($stmt, "iiidsss", 
        $listing_id, $buyer_id, $listing['seller_id'], $total, $cardLastFour, $cardHolder, $paymentRef
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $transaction_id = mysqli_insert_id($conn);
        
        // ============================================
        // Mark listing as sold
        // ============================================
        $updateStmt = mysqli_prepare($conn,
            "UPDATE listings SET is_sold = TRUE, listing_status = 'sold' WHERE listing_id = ?"
        );
        mysqli_stmt_bind_param($updateStmt, "i", $listing_id);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
        
        // ============================================
        // Redirect to confirmation page
        // ============================================
        header('Location: confirmation.php?transaction_id=' . $transaction_id . '&ref=' . $paymentRef);
        exit;
        
    } else {
        // Database error
        $_SESSION['payment_errors'] = ['Payment processing failed. Please try again.'];
        header('Location: checkout.php?listing_id=' . $listing_id);
        exit;
    }
    
    mysqli_stmt_close($stmt);
    
} else {
    // Simulated payment failure
    $_SESSION['payment_errors'] = ['Payment declined. Please check your card details and try again.'];
    header('Location: checkout.php?listing_id=' . $listing_id);
    exit;
}
?>
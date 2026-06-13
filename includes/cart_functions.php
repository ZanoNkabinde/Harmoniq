<?php
/**
 * Harmoniq - Cart Helper Functions (MySQLi)
 * 
 * Functions for managing the shopping cart.
 * Includes this file on any page that needs cart operations.
 */

/**
 * Add an item to the cart
 * Returns: true if added, false if already in cart or error
 */
function addToCart($user_id, $listing_id) {
    global $conn;
    
    // Check if item is already in cart
    $checkStmt = mysqli_prepare($conn, 
        "SELECT cart_id FROM cart_items WHERE user_id = ? AND listing_id = ?"
    );
    mysqli_stmt_bind_param($checkStmt, "ii", $user_id, $listing_id);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);
    
    if (mysqli_stmt_num_rows($checkStmt) > 0) {
        mysqli_stmt_close($checkStmt);
        return false; // Already in cart
    }
    mysqli_stmt_close($checkStmt);
    
    // Verify listing is available
    $listingStmt = mysqli_prepare($conn,
        "SELECT listing_id FROM listings WHERE listing_id = ? AND listing_status = 'approved' AND is_sold = FALSE AND seller_id != ?"
    );
    mysqli_stmt_bind_param($listingStmt, "ii", $listing_id, $user_id);
    mysqli_stmt_execute($listingStmt);
    mysqli_stmt_store_result($listingStmt);
    
    if (mysqli_stmt_num_rows($listingStmt) == 0) {
        mysqli_stmt_close($listingStmt);
        return false; // Listing not available
    }
    mysqli_stmt_close($listingStmt);
    
    // Add to cart
    $insertStmt = mysqli_prepare($conn,
        "INSERT INTO cart_items (user_id, listing_id) VALUES (?, ?)"
    );
    mysqli_stmt_bind_param($insertStmt, "ii", $user_id, $listing_id);
    $result = mysqli_stmt_execute($insertStmt);
    mysqli_stmt_close($insertStmt);
    
    return $result;
}

/**
 * Remove an item from the cart
 */
function removeFromCart($user_id, $listing_id) {
    global $conn;
    
    $stmt = mysqli_prepare($conn,
        "DELETE FROM cart_items WHERE user_id = ? AND listing_id = ?"
    );
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $listing_id);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}

/**
 * Get all cart items for a user with listing details
 */
function getCartItems($user_id) {
    global $conn;
    
    $sql = "SELECT ci.*, l.title, l.price, l.image_path, l.condition_status,
                   l.listing_status, l.is_sold, l.seller_id,
                   u.full_name AS seller_name,
                   c.name AS category_name
            FROM cart_items ci
            JOIN listings l ON ci.listing_id = l.listing_id
            JOIN users u ON l.seller_id = u.user_id
            JOIN categories c ON l.category_id = c.category_id
            WHERE ci.user_id = ?
            ORDER BY ci.added_at DESC";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }
    mysqli_stmt_close($stmt);
    
    return $items;
}

/**
 * Get cart total price
 */
function getCartTotal($user_id) {
    global $conn;
    
    $sql = "SELECT SUM(l.price) AS total
            FROM cart_items ci
            JOIN listings l ON ci.listing_id = l.listing_id
            WHERE ci.user_id = ? AND l.listing_status = 'approved' AND l.is_sold = FALSE";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $row['total'] ?? 0;
}

/**
 * Clear all items from a user's cart
 */
function clearCart($user_id) {
    global $conn;
    
    $stmt = mysqli_prepare($conn, "DELETE FROM cart_items WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}

/**
 * Get cart item count
 */
function getCartCount($user_id) {
    global $conn;
    
    $result = mysqli_query($conn, 
        "SELECT COUNT(*) AS count FROM cart_items WHERE user_id = " . (int)$user_id
    );
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
?>
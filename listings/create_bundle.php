<?php
/**
 * Harmoniq - Create Bundle Page (MySQLi)
 * 
 * Sellers can group their approved listings into a discounted bundle.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($conn)) {
    if (isset($db)) {
        $conn = $db;
    } elseif (isset($connection)) {
        $conn = $connection;
    } elseif (isset($link)) {
        $conn = $link;
    } elseif (defined('DB_HOST') && defined('DB_USERNAME') && defined('DB_PASSWORD') && defined('DB_DATABASE')) {
        $conn = mysqli_connect(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
    } elseif (defined('DB_SERVER') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
        $conn = mysqli_connect(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
    }
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// ============================================
// Handle form submission
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $bundle_price = (float)$_POST['bundle_price'];
    $selected_listings = $_POST['listings'] ?? [];
    
    // Validate
    if (empty($title)) {
        $error = 'Please enter a bundle title.';
    } elseif (count($selected_listings) < 2) {
        $error = 'Select at least 2 items for the bundle.';
    } elseif ($bundle_price <= 0) {
        $error = 'Please enter a valid bundle price.';
    } else {
        // Handle image upload
        $imagePath = 'assets/images/default-instrument.png';
        if (isset($_FILES['bundle_image']) && $_FILES['bundle_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../assets/images/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $extension = pathinfo($_FILES['bundle_image']['name'], PATHINFO_EXTENSION);
            $fileName = 'bundle_' . uniqid() . '.' . $extension;
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['bundle_image']['tmp_name'], $targetPath)) {
                $imagePath = 'assets/images/' . $fileName;
            }
        }
        
        // Insert bundle
        $stmt = mysqli_prepare($conn,
            "INSERT INTO bundles (seller_id, title, description, bundle_price, image_path) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "issds", $user_id, $title, $description, $bundle_price, $imagePath);
        
        if (mysqli_stmt_execute($stmt)) {
            $bundle_id = mysqli_insert_id($conn);
            
            // Add items to bundle
            foreach ($selected_listings as $listing_id) {
                $itemStmt = mysqli_prepare($conn,
                    "INSERT INTO bundle_items (bundle_id, listing_id) VALUES (?, ?)"
                );
                mysqli_stmt_bind_param($itemStmt, "ii", $bundle_id, $listing_id);
                mysqli_stmt_execute($itemStmt);
                mysqli_stmt_close($itemStmt);
            }
            
            $success = 'Bundle created successfully!';
        } else {
            $error = 'Failed to create bundle.';
        }
        mysqli_stmt_close($stmt);
    }
}

// ============================================
// Get seller's approved listings
// ============================================
$listingResult = mysqli_query($conn,
    "SELECT listing_id, title, price, image_path FROM listings 
     WHERE seller_id = $user_id AND listing_status = 'approved' AND is_sold = FALSE
     ORDER BY created_at DESC"
);

include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10 col-sm-12">
            
            <h2 class="mb-2"><i class="bi bi-box-seam"></i> Create a Product Bundle</h2>
            <p class="text-muted mb-4">Group your listings together and offer a discounted price</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                    <a href="bundles.php" class="alert-link">View all bundles</a>
                </div>
            <?php endif; ?>
            
            <form method="post" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm border">
                
                <!-- Bundle Title -->
                <div class="mb-3">
                    <label class="form-label">Bundle Title <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="title" required 
                           placeholder="e.g., Beginner Guitar Starter Pack">
                </div>
                
                <!-- Description -->
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3" 
                              placeholder="Describe what's included in this bundle..."></textarea>
                </div>
                
                <!-- Bundle Price -->
                <div class="mb-3">
                    <label class="form-label">Bundle Price (ZAR) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">R</span>
                        <input type="number" class="form-control" name="bundle_price" step="0.01" min="0" required
                               placeholder="Enter discounted bundle price">
                    </div>
                    <small class="text-muted">Set a price lower than the combined individual prices to attract buyers</small>
                </div>
                
                <!-- Bundle Image -->
                <div class="mb-3">
                    <label class="form-label">Bundle Image</label>
                    <input type="file" class="form-control" name="bundle_image" accept="image/*">
                </div>
                
                <!-- Select Listings -->
                <div class="mb-3">
                    <label class="form-label">Select Items for Bundle <span class="text-danger">*</span></label>
                    <p class="small text-muted">Select at least 2 items from your approved listings</p>
                    
                    <?php if (mysqli_num_rows($listingResult) == 0): ?>
                        <div class="alert alert-warning">
                            You don't have any approved listings. <a href="create.php">Create a listing</a> first.
                        </div>
                    <?php else: ?>
                        <?php while ($listing = mysqli_fetch_assoc($listingResult)): ?>
                            <div class="form-check card p-2 mb-2">
                                <input class="form-check-input" type="checkbox" name="listings[]" 
                                       value="<?= $listing['listing_id'] ?>" 
                                       id="listing<?= $listing['listing_id'] ?>">
                                <label class="form-check-label" for="listing<?= $listing['listing_id'] ?>">
                                    <strong><?= htmlspecialchars($listing['title']) ?></strong>
                                    <span class="text-muted ms-2">R <?= number_format($listing['price'], 2) ?></span>
                                </label>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Submit -->
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-box-seam"></i> Create Bundle
                </button>
            </form>
            
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
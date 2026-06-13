<?php

/**
 * Harmoniq - Create Listing Page (MySQLi)
 * 
 * Allows logged-in users to list instruments for sale.
 * New listings require admin approval before going live.
 */
// START SESSION FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once '../config/database.php';

// Check database connection
if (!isset($conn) || !$conn) {
    die('Database connection failed.');
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Block buyer-only accounts from selling
if ($_SESSION['role'] == 'buyer') {
    header('Location: ../index.php');
    exit;
}

$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get seller ID from session
    $seller_id = $_SESSION['user_id'];

    // Sanitize form inputs
    $title       = trim($_POST['title']);
    $category_id = (int)$_POST['category_id'];
    $brand       = trim($_POST['brand'] ?? '');
    $model       = trim($_POST['model'] ?? '');
    $price       = (float)$_POST['price'];
    $condition   = $_POST['condition_status'];
    $description = trim($_POST['description'] ?? '');

    // ============================================
    // Handle Image Upload
    // ============================================
    $imagePath = null; // No default image

    if (isset($_FILES['instrument_image']) && $_FILES['instrument_image']['error'] === UPLOAD_ERR_OK) {
        // Image provided — process it
        $uploadDir = '../assets/images/';
        // ... rest of upload code ...
    } else {
        // No image uploaded
        $error = 'Please upload an image of your instrument.';
    }

    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = $_FILES['instrument_image']['type'];

    if (in_array($fileType, $allowedTypes)) {
        // Generate unique filename
        $extension = pathinfo($_FILES['instrument_image']['name'], PATHINFO_EXTENSION);
        $fileName = 'instrument_' . uniqid() . '.' . $extension;
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['instrument_image']['tmp_name'], $targetPath)) {
            $imagePath = 'assets/images/' . $fileName;
        } else {
            $error = 'Failed to upload image. Please try again.';
        }
    } else {
        $error = 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.';
    }
}

// ============================================
// Validation
// ============================================
if (empty($title) || $category_id <= 0) {
    $error = 'Title and category are required.';
} elseif ($price <= 0) {
    $error = 'Please enter a valid price greater than R0.';
} elseif (empty($error)) {
    // ============================================
    // Insert listing (status: pending approval)
    // ============================================

    // Get pickup location fields
    $pickup_address  = trim($_POST['pickup_address'] ?? '');
    $pickup_city     = trim($_POST['pickup_city'] ?? '');
    $pickup_province = $_POST['pickup_province'] ?? '';
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO listings (seller_id, title, category_id, brand, model, description, price, condition_status, image_path, listing_status) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
    );
    mysqli_stmt_bind_param(
        $stmt,
        "isisssdss",
        $seller_id,
        $title,
        $category_id,
        $brand,
        $model,
        $description,
        $price,
        $condition,
        $imagePath
    );

    if (mysqli_stmt_execute($stmt)) {
        $success = 'Your instrument has been listed! It will appear on the marketplace after admin approval.';
    } else {
        $error = 'Failed to list instrument. Please try again.';
    }
    mysqli_stmt_close($stmt);
}

// Fetch categories for dropdown
$catResult = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10 col-sm-12">

            <h2 class="mb-2"><i class="bi bi-plus-circle"></i> List Your Instrument</h2>
            <p class="text-muted mb-4">Fill in the details below. Listings are reviewed by our team before going live.</p>

            <!-- Messages -->
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                    <a href="my_listings.php" class="alert-link">View your listings</a>
                </div>
            <?php endif; ?>

            <!-- Listing Form -->
            <form method="post" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm border"
                action="/harmoniq/listings/create.php">

                <div class="row">
                    <!-- Title -->
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" required
                            placeholder="e.g., Yamaha F310 Acoustic Guitar">
                    </div>

                    <!-- Price -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Price (ZAR) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">R</span>
                            <input type="number" class="form-control" name="price" step="0.01" min="0" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Category -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select...</option>
                            <?php while ($cat = mysqli_fetch_assoc($catResult)): ?>
                                <option value="<?= $cat['category_id'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Brand -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Brand</label>
                        <input type="text" class="form-control" name="brand" placeholder="e.g., Yamaha">
                    </div>

                    <!-- Model -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Model</label>
                        <input type="text" class="form-control" name="model" placeholder="e.g., F310">
                    </div>
                </div>

                <!-- Condition -->
                <div class="mb-3">
                    <label class="form-label">Condition <span class="text-danger">*</span></label>
                    <select class="form-select" name="condition_status" required>
                        <option value="New">New</option>
                        <option value="Like New">Like New</option>
                        <option value="Good" selected>Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Needs Repair">Needs Repair</option>
                    </select>
                </div>

                <!-- Description -->
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="4"
                        placeholder="Describe your instrument's condition, history, sound quality, and any accessories included...">
                        </textarea>
                </div>

                <!-- Pickup Location Section -->
                <div class="card bg-light mb-3">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-geo-alt"></i> Pickup Location</h5>
                        <p class="text-muted small">Buyers will collect the item from this location.</p>

                        <div class="mb-2">
                            <label class="form-label">Pickup Address</label>
                            <input type="text" class="form-control" name="pickup_address" placeholder="e.g., 13 Winston Avenue Rivonia, Santon">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">City</label>
                                <input type="text" class="form-control" name="pickup_city" placeholder="e.g., Johannesburg">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Province</label>
                                <select class="form-select" name="pickup_province">
                                    <option value="">Select Province</option>
                                    <option value="Gauteng">Gauteng</option>
                                    <option value="Western Cape">Western Cape</option>
                                    <option value="KwaZulu-Natal">KwaZulu-Natal</option>
                                    <option value="Eastern Cape">Eastern Cape</option>
                                    <option value="Free State">Free State</option>
                                    <option value="Limpopo">Limpopo</option>
                                    <option value="Mpumalanga">Mpumalanga</option>
                                    <option value="North West">North West</option>
                                    <option value="Northern Cape">Northern Cape</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Image Upload -->
                <div class="mb-3">
                    <label class="form-label">Instrument Photo <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" name="instrument_image" accept="image/*" required>
                    <small class="text-muted">Required. Upload a clear photo (JPG, PNG, GIF, WEBP). Max 5MB.</small>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-cloud-upload"></i> List Instrument
                </button>

            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
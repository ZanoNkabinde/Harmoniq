<?php

/**
 * Harmoniq - Browse Instruments Page (MySQLi)
 * 
 * Displays all approved listings with search and filter functionality.
 */

require_once '../config/database.php';

// ============================================
// Get filter parameters from URL
// ============================================
$search     = $_GET['search'] ?? '';
$category   = $_GET['category'] ?? '';
$condition  = $_GET['condition'] ?? '';
$minPrice   = $_GET['min_price'] ?? '';
$maxPrice   = $_GET['max_price'] ?? '';
$sort       = $_GET['sort'] ?? 'newest';

// ============================================
// Build dynamic query with filters
// ============================================
$sql = "SELECT l.*, c.name AS category_name, u.full_name AS seller_name,
        (SELECT AVG(rating) FROM reviews WHERE reviewed_user_id = u.user_id) AS avg_rating,
        (SELECT COUNT(*) FROM reviews WHERE reviewed_user_id = u.user_id) AS review_count
        FROM listings l
        JOIN categories c ON l.category_id = c.category_id
        JOIN users u ON l.seller_id = u.user_id
        WHERE l.listing_status = 'approved' AND l.is_sold = FALSE";

// Array to hold parameter values
$params = [];
$types  = ""; // For mysqli bind_param

// Add search filter
if (!empty($search)) {
    $sql .= " AND (l.title LIKE ? OR l.brand LIKE ? OR l.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "sss";
}

// Add category filter
if (!empty($category)) {
    $sql .= " AND c.slug = ?";
    $params[] = $category;
    $types .= "s";
}

// Add condition filter
if (!empty($condition)) {
    $sql .= " AND l.condition_status = ?";
    $params[] = $condition;
    $types .= "s";
}

// Add price range filter
if (!empty($minPrice)) {
    $sql .= " AND l.price >= ?";
    $params[] = $minPrice;
    $types .= "d";
}
if (!empty($maxPrice)) {
    $sql .= " AND l.price <= ?";
    $params[] = $maxPrice;
    $types .= "d";
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $sql .= " ORDER BY l.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY l.price DESC";
        break;
    case 'oldest':
        $sql .= " ORDER BY l.created_at ASC";
        break;
    default: // newest
        $sql .= " ORDER BY l.created_at DESC";
}

// ============================================
// Execute query with prepared statement
// ============================================
if (!isset($conn) || !$conn) {
    die("Database connection failed. Please try again later.");
}

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Query preparation failed: " . mysqli_error($conn));
}

// Bind parameters if any filters are set
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$listingsResult = mysqli_stmt_get_result($stmt);

// ============================================
// Fetch categories for filter dropdown
// ============================================
$catResult = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

include '../includes/header.php';
?>

<div class="container-fluid px-0">

    <!-- Page Title -->
    <h2 class="mb-3"><i class="bi bi-search"></i> Browse Instruments</h2>
    <p class="text-muted">Find the perfect instrument from trusted sellers across South Africa</p>

    <!-- ============================================
         SEARCH & FILTER BAR
         ============================================ -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-2">

                <!-- Search Field -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <input type="text" class="form-control" name="search"
                        placeholder="Search instruments..."
                        value="<?= htmlspecialchars($search) ?>">
                </div>

                <!-- Category Filter -->
                <div class="col-lg-2 col-md-6 col-sm-12">
                    <select class="form-select" name="category">
                        <option value="">All Categories</option>
                        <?php while ($cat = mysqli_fetch_assoc($catResult)): ?>
                            <option value="<?= $cat['slug'] ?>"
                                <?= $category == $cat['slug'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Condition Filter -->
                <div class="col-lg-2 col-md-6 col-sm-12">
                    <select class="form-select" name="condition">
                        <option value="">Any Condition</option>
                        <option value="New" <?= $condition == 'New' ? 'selected' : '' ?>>New</option>
                        <option value="Like New" <?= $condition == 'Like New' ? 'selected' : '' ?>>Like New</option>
                        <option value="Good" <?= $condition == 'Good' ? 'selected' : '' ?>>Good</option>
                        <option value="Fair" <?= $condition == 'Fair' ? 'selected' : '' ?>>Fair</option>
                    </select>
                </div>

                <!-- Price Range -->
                <div class="col-lg-2 col-md-6 col-sm-12">
                    <input type="number" class="form-control" name="min_price"
                        placeholder="Min Price (R)" value="<?= htmlspecialchars($minPrice) ?>">
                </div>
                <div class="col-lg-1 col-md-6 col-sm-12">
                    <input type="number" class="form-control" name="max_price"
                        placeholder="Max" value="<?= htmlspecialchars($maxPrice) ?>">
                </div>

                <!-- Sort & Filter Button -->
                <div class="col-lg-2 col-md-6 col-sm-12">
                    <select class="form-select mb-2" name="sort">
                        <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    </select>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i> Apply Filters
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- ============================================
         RESULTS COUNT
         ============================================ -->
    <p class="text-muted mb-3">
        Found <strong><?= mysqli_num_rows($listingsResult) ?></strong> instrument(s)
    </p>

    <!-- ============================================
         LISTINGS GRID
         ============================================ -->
    <?php if (mysqli_num_rows($listingsResult) == 0): ?>
        <div class="alert alert-info text-center py-5">
            <i class="bi bi-search display-1"></i>
            <h4>No instruments found</h4>
            <p>Try adjusting your filters or <a href="create.php">list an instrument</a>.</p>
        </div>
    <?php else: ?>
        <div class="row">
            <?php while ($listing = mysqli_fetch_assoc($listingsResult)): ?>
                <div class="col-lg-4 col-md-6 col-sm-12 mb-4">
                    <div class="card h-100 position-relative">

                        <!-- Condition Badge -->
                        <span class="badge bg-<?=
                                                $listing['condition_status'] == 'New' ? 'success' : ($listing['condition_status'] == 'Like New' ? 'primary' : 'info')
                                                ?> badge-condition">
                            <?= htmlspecialchars($listing['condition_status']) ?>
                        </span>

                        <!-- Instrument Image -->
                        <?php if (!empty($listing['image_path'])): ?>
                            <img src="/harmoniq/<?= htmlspecialchars($listing['image_path']) ?>"
                                alt="<?= htmlspecialchars($listing['title']) ?>"
                                style="width: 100%; height: 400px; object-fit: cover;">
                        <?php else: ?>
                            <div class="img-placeholder large"></div>
                        <?php endif; ?>

                        <!-- Card Details -->
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($listing['title']) ?></h5>
                            <p class="text-muted small mb-1">
                                <?= htmlspecialchars($listing['brand'] ?: 'Unknown Brand') ?>
                            </p>
                            <p class="text-muted small">
                                <i class="bi bi-tag"></i> <?= htmlspecialchars($listing['category_name']) ?>
                            </p>

                            <!-- Price -->
                            <p class="price-tag mt-auto">R <?= number_format($listing['price'], 2) ?></p>

                            <!-- Seller Info with Rating -->
                            <p class="small text-muted mb-2">
                                <i class="bi bi-person"></i> <?= htmlspecialchars($listing['seller_name']) ?>
                                <?php if ($listing['avg_rating']): ?>
                                    <span class="star-rating ms-1">
                                        <?php
                                        // Display star rating
                                        $rating = round($listing['avg_rating']);
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $rating ? '★' : '☆';
                                        }
                                        ?>
                                        (<?= $listing['review_count'] ?>)
                                    </span>
                                <?php endif; ?>
                            </p>

                            <!-- View Details Button -->
                            <a href="details.php?id=<?= $listing['listing_id'] ?>"
                                class="btn btn-outline-primary w-100">
                                <i class="bi bi-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

</div>

<?php
mysqli_stmt_close($stmt);
include '../includes/footer.php';
?>
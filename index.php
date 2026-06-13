<?php

/**
 * Harmoniq - Homepage
 * 
 * Displays hero section, platform stats, and recent approved listings.
 */

// Include database connection
require_once 'config/database.php';

// Fetch recent approved listings (limit 6 for homepage display)
$recentQuery = "SELECT l.*, c.name AS category_name, u.full_name AS seller_name 
                FROM listings l
                JOIN categories c ON l.category_id = c.category_id
                JOIN users u ON l.seller_id = u.user_id
                WHERE l.listing_status = 'approved' AND l.is_sold = FALSE
                ORDER BY l.created_at DESC
                LIMIT 6";
$recentResult = mysqli_query($conn, $recentQuery);

// Include header
include 'includes/header.php';
?>

<!-- ============================================
     HERO SECTION
     Main banner with call-to-action buttons
     ============================================ -->
<div class="hero-section text-center">
    <h1 class="display-4 fw-bold">Welcome to Harmoniq</h1>
    <p class="lead mb-3">South Africa's Trusted Marketplace for Musical Instruments</p>
    <p class="mb-4">Buy, sell, and trade instruments safely within your music community</p>
    <div>
        <a href="listings/browse.php" class="btn btn-light btn-lg me-3">
            <i class="bi bi-search"></i> Browse Instruments
        </a>
        <a href="auth/register.php" class="btn btn-outline-light btn-lg">
            <i class="bi bi-person-plus"></i> Join Harmoniq
        </a>
    </div>
</div>

<!-- ============================================
     FEATURE HIGHLIGHTS
     Three cards showing platform benefits
     ============================================ -->
<div class="row text-center mb-5">
    <div class="col-md-4 mb-3">
        <div class="feature-card h-100">
            <i class="bi bi-people-fill display-3 text-primary"></i>
            <h3 class="mt-3">Community Driven</h3>
            <p class="text-muted">Connect directly with musicians and sellers across South Africa. No middlemen, no extra fees.</p>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="feature-card h-100">
            <i class="bi bi-shield-check display-3 text-success"></i>
            <h3 class="mt-3">Secure Trading</h3>
            <p class="text-muted">Verified accounts, admin-approved listings, and transparent ratings keep our marketplace safe.</p>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="feature-card h-100">
            <i class="bi bi-music-note-beamed display-3 text-warning"></i>
            <h3 class="mt-3">For Musicians</h3>
            <p class="text-muted">Built specifically for the music community. Find guitars, keyboards, studio gear, and more.</p>
        </div>
    </div>
</div>

<!-- ============================================
     RECENT LISTINGS SECTION
     Shows latest approved instruments
     ============================================ -->
<h2 class="mb-4">
    <i class="bi bi-clock-history"></i> Recently Listed Instruments
</h2>

<?php if (mysqli_num_rows($recentResult) == 0): ?>
    <!-- No listings available yet -->
    <div class="alert alert-info text-center py-5">
        <i class="bi bi-music-note display-1"></i>
        <h4>No instruments listed yet!</h4>
        <p>Be the first to <a href="auth/register.php" class="fw-bold">join Harmoniq</a> and list your instrument.</p>
    </div>
<?php else: ?>
    <!-- Display listing cards -->
    <div class="row">
        <?php while ($listing = mysqli_fetch_assoc($recentResult)): ?>
            <div class="col-md-4 mb-4">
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
                            class="card-img-top"
                            alt="<?= htmlspecialchars($listing['title']) ?>">
                    <?php else: ?>
                        <div class="img-placeholder"></div>
                    <?php endif; ?>

                    <!-- Card Body -->
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= htmlspecialchars($listing['title']) ?></h5>

                        <p class="text-muted small mb-1">
                            <?= htmlspecialchars($listing['brand'] ?: 'Unknown Brand') ?>
                            <?= htmlspecialchars($listing['model'] ?? '') ?>
                        </p>

                        <p class="text-muted small">
                            <i class="bi bi-tag"></i> <?= htmlspecialchars($listing['category_name']) ?>
                        </p>

                        <!-- Price -->
                        <p class="price-tag mt-auto">R <?= number_format($listing['price'], 2) ?></p>

                        <!-- Seller Info -->
                        <p class="small text-muted mb-2">
                            <i class="bi bi-person"></i> <?= htmlspecialchars($listing['seller_name']) ?>
                        </p>

                        <!-- View Details Button -->
                        <a href="listings/details.php?id=<?= $listing['listing_id'] ?>"
                            class="btn btn-outline-primary w-100">
                            <i class="bi bi-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <!-- Link to browse all listings -->
    <div class="text-center mt-3">
        <a href="listings/browse.php" class="btn btn-primary btn-lg">
            <i class="bi bi-grid"></i> View All Listings
        </a>
    </div>
<?php endif; ?>

<?php
// Include footer
include 'includes/footer.php';
?>
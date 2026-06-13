<?php

/**
 * Harmoniq - Bundle Details Page (MySQLi)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($conn)) {
    if (isset($connection)) {
        $conn = $connection;
    } elseif (isset($db)) {
        $conn = $db;
    } elseif (isset($mysqli)) {
        $conn = $mysqli;
    } elseif (isset($link)) {
        $conn = $link;
    }
}

$bundle_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($bundle_id <= 0) {
    header('Location: bundles.php');
    exit;
}

// Fetch bundle
$bundleResult = mysqli_query(
    $conn,
    "SELECT b.*, u.full_name AS seller_name, u.user_id AS seller_id,
            (SELECT SUM(l.price) FROM bundle_items bi JOIN listings l ON bi.listing_id = l.listing_id WHERE bi.bundle_id = b.bundle_id) AS original_price
     FROM bundles b
     JOIN users u ON b.seller_id = u.user_id
     WHERE b.bundle_id = $bundle_id AND b.is_active = TRUE"
);

if (mysqli_num_rows($bundleResult) == 0) {
    header('Location: bundles.php');
    exit;
}

$bundle = mysqli_fetch_assoc($bundleResult);

// Fetch bundle items
$itemsResult = mysqli_query(
    $conn,
    "SELECT l.*, c.name AS category_name
     FROM bundle_items bi
     JOIN listings l ON bi.listing_id = l.listing_id
     JOIN categories c ON l.category_id = c.category_id
     WHERE bi.bundle_id = $bundle_id"
);

$items = [];
$totalOriginal = 0;
while ($item = mysqli_fetch_assoc($itemsResult)) {
    $items[] = $item;
    $totalOriginal += $item['price'];
}

$savings = $totalOriginal - $bundle['bundle_price'];
$savingsPercent = $totalOriginal > 0 ? round(($savings / $totalOriginal) * 100) : 0;

include '../includes/header.php';
?>

<div class="container py-4">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/harmoniq/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="bundles.php">Bundles</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($bundle['title']) ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Bundle Info -->
        <div class="col-lg-6 col-md-6 col-sm-12 mb-4">
            <?php if (!empty($bundle['image_path'])): ?>
                <img src="/harmoniq/<?= htmlspecialchars($bundle['image_path']) ?>"
                    class="img-fluid rounded" alt="<?= htmlspecialchars($bundle['title']) ?>">
            <?php else: ?>
                <div class="img-placeholder large"></div>
            <?php endif; ?>
        </div>

        <div class="col-lg-6 col-md-6 col-sm-12">
            <h2><?= htmlspecialchars($bundle['title']) ?></h2>
            <p class="text-muted">By <?= htmlspecialchars($bundle['seller_name']) ?></p>
            <p><?= nl2br(htmlspecialchars($bundle['description'] ?? '')) ?></p>

            <!-- Price -->
            <div class="mb-3">
                <p class="text-muted mb-0" style="text-decoration: line-through;">
                    Original Price: R <?= number_format($totalOriginal, 2) ?>
                </p>
                <h3 class="price-tag">Bundle Price: R <?= number_format($bundle['bundle_price'], 2) ?></h3>
                <p class="text-success">You save: R <?= number_format($savings, 2) ?> (<?= $savingsPercent ?>%)</p>
            </div>

            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $bundle['seller_id']): ?>
                <a href="bundles.php?action=add_bundle&id=<?= $bundle_id ?>" class="btn btn-success btn-lg w-100">
                    <i class="bi bi-cart-plus"></i> Add Bundle to Cart
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bundle Items -->
    <h4 class="mt-4">Items Included (<?= count($items) ?>)</h4>
    <div class="row">
        <?php foreach ($items as $item): ?>
            <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                <div class="card h-100">
                    <?php if (!empty($item['image_path'])): ?>
                        <img src="/harmoniq/<?= htmlspecialchars($item['image_path']) ?>"
                            class="card-img-top" alt="<?= htmlspecialchars($item['title']) ?>"
                            style="height: 130px; object-fit: cover;">
                    <?php else: ?>
                        <div class="img-placeholder small"></div>
                    <?php endif; ?>
                    <div class="card-body p-2">
                        <h6 class="small"><?= htmlspecialchars($item['title']) ?></h6>
                        <p class="text-muted small mb-0">R <?= number_format($item['price'], 2) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
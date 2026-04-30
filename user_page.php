<?php
require_once 'config.php';
require_once 'includes/notification_service.php';
session_start();

$user_email = $_SESSION['email'] ?? null;
$is_logged_in = !empty($user_email);

$fav_ids = get_favorite_car_ids($conn, $user_email);
[$notifications, $unread_count] = build_user_notifications($conn, $user_email, $fav_ids);
handle_notification_actions($conn, $user_email, $notifications);

$filter = $_GET['filter'] ?? 'all';
$filter_favorite = $_GET['filter_favorite'] ?? 'all';
$where = "1=1";

// Only show active cars (not inactive)
$where .= " AND (status IS NULL OR status != 'inactive')";

if ($filter === 'active') {
    $where .= " AND (status IS NULL OR status != 'sold')";
} elseif ($filter === 'sold') {
    $where .= " AND status = 'sold'";
}

if ($filter_favorite === 'fav' && $user_email) {
    $car_ids = implode(',', $fav_ids);
    if (!empty($car_ids)) {
        $where .= " AND id IN ($car_ids)";
    } else {
        $where .= " AND id = 0";
    }
}

if (!empty($_GET['search'])) {
    $s = $conn->real_escape_string($_GET['search']);
    $where .= " AND (name LIKE '%$s%' OR model LIKE '%$s%')";
}

if (!empty($_GET['min_price']) && !empty($_GET['max_price'])) {
    $min = (int)$_GET['min_price'];
    $max = (int)$_GET['max_price'];
    $where .= " AND price BETWEEN $min AND $max";
}

$sort_by = $_GET['sort_by'] ?? 'newest';
$order_by = "ORDER BY id DESC";
if ($sort_by === 'price-asc') {
    $order_by = "ORDER BY price ASC";
} elseif ($sort_by === 'price-desc') {
    $order_by = "ORDER BY price DESC";
}

// Get cars with price history information - calculate discount in real-time
$cars = $conn->query("
    SELECT c.*,
           ph_max.max_price as original_price,
           CASE
               WHEN ph_max.max_price IS NOT NULL AND c.price < ph_max.max_price
               THEN ROUND(((ph_max.max_price - c.price) / ph_max.max_price) * 100)
               ELSE 0
           END as calculated_discount
    FROM cars c
    LEFT JOIN (
        SELECT car_id, MAX(old_price) as max_price
        FROM price_history
        GROUP BY car_id
    ) ph_max ON c.id = ph_max.car_id
    WHERE $where
    $order_by
");

// Check if ANY filter is actually active (non-default values)
$has_active_filters = false;

// Check search filter
if (!empty($_GET['search'])) {
    $has_active_filters = true;
}

// Check price range filter
if (!empty($_GET['min_price']) && !empty($_GET['max_price'])) {
    $has_active_filters = true;
}

// Check favorite filter (only 'fav' is active, not 'all')
if ($filter_favorite === 'fav') {
    $has_active_filters = true;
}

// Check sort by (only if not 'newest')
if ($sort_by !== 'newest') {
    $has_active_filters = true;
}

// Check status filter (only if not 'all')
if ($filter !== 'all') {
    $has_active_filters = true;
}

$panel_open = $has_active_filters || (isset($_GET['filter_panel_open']) && $_GET['filter_panel_open'] === '1');

// Get notification message if there are discounted cars (calculate in real-time)
$discount_notification = '';
$discount_cars_count = 0;
$discount_cars = [];
$cars_for_notification = $conn->query("
    SELECT DISTINCT c.id, c.name, ph.new_price, ph.old_price,
           ROUND(((ph.old_price - ph.new_price) / ph.old_price) * 100) as discount_percentage
    FROM price_history ph
    JOIN cars c ON ph.car_id = c.id
    WHERE ph.new_price < ph.old_price 
    AND (c.status IS NULL OR c.status != 'sold') 
    AND c.status != 'inactive'
    ORDER BY ph.changed_at DESC
    LIMIT 5
");
$discount_cars_count = $cars_for_notification->num_rows;
if ($discount_cars_count > 0) {
    while($dc = $cars_for_notification->fetch_assoc()) {
        $discount_cars[] = $dc;
    }
    $discount_notification = "🎉 SPECIAL OFFER! {$discount_cars_count} car(s) with discounts available! Check them out below! 🎉";
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>BML Cars - Modern Search</title>
<link rel="stylesheet" href="css/user_page.css">
</head>
<body data-has-active-filters="<?= $has_active_filters ? 'true' : 'false' ?>">

<?php if (isset($_SESSION['_admin_backup'])): ?>
<div class="impersonation-banner">
    <span>👁️ Viewing as <strong><?= htmlspecialchars($_SESSION['name']); ?></strong> (<?= htmlspecialchars($_SESSION['email']); ?>)</span>
    <a href="stop_impersonate.php">← Return to Admin</a>
</div>
<style>body { padding-top: 44px; }</style>
<?php endif; ?>

<?php include __DIR__ . '/components/user_navbar.php'; ?>

<?php if ($discount_notification && (!isset($_COOKIE['discount_notif_closed']) || $_COOKIE['discount_notif_closed'] != '1')): ?>
<div class="notification-banner" id="discountNotification">
    <div class="message">
        <span>🎉</span>
        <?= htmlspecialchars($discount_notification); ?>
    </div>
    <button class="close-notif" onclick="closeNotification()">✕ Dismiss</button>
</div>
<?php endif; ?>

<?php include __DIR__ . '/components/user_filter_panel.php'; ?>

<?php
// Compute quick stats for the hero bar
$total_res  = $conn->query("SELECT COUNT(*) as c FROM cars WHERE status != 'inactive'");
$total_cars = $total_res->fetch_assoc()['c'] ?? 0;

$active_res  = $conn->query("SELECT COUNT(*) as c FROM cars WHERE (status IS NULL OR status = 'active')");
$active_cars = $active_res->fetch_assoc()['c'] ?? 0;

$disc_res    = $conn->query("SELECT COUNT(DISTINCT car_id) as c FROM price_history ph JOIN cars c ON ph.car_id=c.id WHERE ph.new_price < ph.old_price AND (c.status IS NULL OR c.status='active')");
$disc_cars   = $disc_res->fetch_assoc()['c'] ?? 0;

$fav_count   = count($fav_ids);
?>

<div class="hero-stats-bar">
    <div class="hero-stat">
        <div class="hero-stat-icon cyan">🚗</div>
        <div class="hero-stat-info">
            <span class="hero-stat-num"><?= $total_cars ?></span>
            <span class="hero-stat-label">Total Cars</span>
        </div>
    </div>
    <div class="hero-stat">
        <div class="hero-stat-icon green">🟢</div>
        <div class="hero-stat-info">
            <span class="hero-stat-num"><?= $active_cars ?></span>
            <span class="hero-stat-label">Available</span>
        </div>
    </div>
    <div class="hero-stat">
        <div class="hero-stat-icon amber">🔥</div>
        <div class="hero-stat-info">
            <span class="hero-stat-num"><?= $disc_cars ?></span>
            <span class="hero-stat-label">On Sale</span>
        </div>
    </div>
    <div class="hero-stat">
        <div class="hero-stat-icon purple">💖</div>
        <div class="hero-stat-info">
            <span class="hero-stat-num"><?= $fav_count ?></span>
            <span class="hero-stat-label">Saved</span>
        </div>
    </div>
</div>

<?php $result_count = $cars->num_rows; ?>
<div class="section-header">
    <span class="section-title">Browse Cars</span>
    <span class="section-count"><?= $result_count ?> result<?= $result_count != 1 ? 's' : '' ?></span>
</div>

<div class="container-cars">
<?php if ($result_count == 0): ?>
    <div class="empty-state">
        <span class="empty-state-icon">🔍</span>
        <h3>No cars match your filters</h3>
        <p>Try adjusting or resetting your search criteria.</p>
    </div>
<?php endif; ?>

<?php $card_index = 0; ?>
<?php while($row = $cars->fetch_assoc()):
    $card_index++;
    $img_res = $conn->query("SELECT image FROM car_images WHERE car_id=".$row['id']." LIMIT 1");
    $img_data = $img_res->fetch_assoc();
    $image = $img_data['image'] ?? 'default.jpg';
    $is_sold = ($row['status'] ?? 'active') === 'sold';
    $has_discount = false;
    $original_price = $row['price'];
    $display_price = $row['price'];
    $discount_percent = 0;
    $save_amount = 0;
    $original_price = 0;

    if ($row['calculated_discount'] > 0 && $row['original_price'] && $row['price'] < $row['original_price'] && !$is_sold) {
        $has_discount = true;
        $original_price = $row['original_price'];
        $display_price = $row['price'];
        $discount_percent = $row['calculated_discount'];
        $save_amount = $original_price - $display_price;
    }

    $is_featured = ($card_index % 5 === 0);

    // Spec chip data
    $mileage_fmt = '';
    if (!empty($row['mileage'])) {
        $mileage_fmt = number_format((int)$row['mileage'], 0, ',', '.') . ' km';
    }
    $transmission = htmlspecialchars($row['transmission'] ?? 'Manual');
    $color        = htmlspecialchars($row['color'] ?? '');
    $fuel_disp    = htmlspecialchars($row['fuel_type'] ?? 'Gasoline');
    $view_count   = (int)($row['view_count'] ?? 0);
    $fav_count_c  = (int)($row['favorite_count'] ?? 0);
?>
    <div class="card <?= $is_featured ? 'featured-card' : '' ?>" data-id="<?= $row['id']; ?>"
         data-name="<?= htmlspecialchars($row['name']); ?>"
         data-price="<?= number_format($display_price, 0, ',', '.'); ?>"
         data-year="<?= (int)$row['year']; ?>"
         data-fuel="<?= $fuel_disp; ?>"
         data-mileage="<?= $mileage_fmt; ?>"
         data-transmission="<?= $transmission; ?>"
         data-color="<?= $color; ?>"
         data-views="<?= $view_count; ?>"
         data-fav="<?= $fav_count_c; ?>"
         data-img="uploads/<?= htmlspecialchars($image); ?>">
        <div class="card-img-wrap <?= $is_sold ? 'is-sold' : '' ?>">
            <div class="compare-check-wrap">
                <input type="checkbox" class="compare-checkbox" title="Add to compare" onchange="toggleCompare(this)">
            </div>
            <img src="uploads/<?= htmlspecialchars($image); ?>" alt="<?= htmlspecialchars($row['name']); ?>">
            <?php if($is_sold): ?>
                <div class="sold-badge">SOLD</div>
            <?php endif; ?>
            <?php if($has_discount): ?>
                <div class="discount-flag">🔥 -<?= $discount_percent; ?>% OFF!</div>
            <?php endif; ?>
        </div>
        
        <div class="card-content">
            <h3 class="card-title"><?= htmlspecialchars($row['name']); ?></h3>

            <div class="chips-row">
                <span class="chip chip-year"><?= (int)$row['year']; ?></span>
                <span class="chip chip-fuel"><?= $fuel_disp; ?></span>
                <span class="chip chip-trans"><?= $transmission; ?></span>
                <?php if ($mileage_fmt): ?>
                    <span class="chip chip-mile">📍 <?= $mileage_fmt; ?></span>
                <?php endif; ?>
                <?php if ($color): ?>
                    <span class="chip chip-color">🎨 <?= $color; ?></span>
                <?php endif; ?>
            </div>

            <div class="price-container">
                <?php if($has_discount): ?>
                    <span class="old-price">€<?= number_format($original_price, 0, ',', '.'); ?></span>
                    <span class="price">€<?= number_format($display_price, 0, ',', '.'); ?></span>
                    <span class="discount-badge">Save €<?= number_format($save_amount, 0, ',', '.'); ?></span>
                <?php else: ?>
                    <span class="price">€<?= number_format($display_price, 0, ',', '.'); ?></span>
                <?php endif; ?>
            </div>

            <?php if($has_discount && $row['last_discount_date']): ?>
                <div class="meta">⏰ Sale since <?= date('M d, Y', strtotime($row['last_discount_date'])); ?></div>
            <?php endif; ?>

            <div class="chips-row">
                <?php if ($view_count > 0): ?>
                    <span class="chip chip-views">👁 <?= $view_count; ?> view<?= $view_count != 1 ? 's' : ''; ?></span>
                <?php endif; ?>
                <?php if ($fav_count_c > 0): ?>
                    <span class="chip chip-fav">❤️ <?= $fav_count_c; ?> saved</span>
                <?php endif; ?>
            </div>

            <div class="card-actions">
                <a href="car_details.php?id=<?= $row['id']; ?>" class="btn primary">View Details →</a>
                <?php 
                $query_params = $_GET;
                $query_params['filter'] = $filter;
                $ret = urlencode('user_page.php?' . http_build_query($query_params));
                ?>
                <?php if ($is_logged_in): ?>
                    <a href="favorite.php?car_id=<?= $row['id']; ?>&return=<?= $ret ?>" class="save-link <?= in_array((int)$row['id'],$fav_ids) ? 'saved' : '' ?>">
                        <?= in_array((int)$row['id'],$fav_ids) ? '💖 Unsave' : '🤍 Save' ?>
                    </a>
                <?php else: ?>
                    <a href="index.php" class="save-link">🤍 Save</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endwhile; ?>
</div>

<?php include __DIR__ . '/components/user_footer.php'; ?>

<?php include __DIR__ . '/components/user_compare_ui.php'; ?>

<script src="js/user_page.js"></script>
</body>
</html>

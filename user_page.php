<?php
require_once 'config.php';
session_start();

$user_email = $_SESSION['email'] ?? null;
$is_logged_in = !empty($user_email);

$fav_ids = [];
if ($user_email) {
    $res = $conn->query("SELECT car_id FROM favorites WHERE user_email='".$conn->real_escape_string($user_email)."'");
    while ($f = $res->fetch_assoc()) {
        $fav_ids[] = (int)$f['car_id'];
    }
}

// Check for notifications on favorited cars (discounts or sold status)
$notifications = [];
$unread_count = 0;

if (!empty($fav_ids)) {
    $fav_ids_str = implode(',', $fav_ids);
    
    // Check for discounted favorited cars (calculate discount in real-time)
    $discount_check = $conn->query("
        SELECT DISTINCT c.id, c.name, 
               ph.old_price, ph.new_price, ph.changed_at,
               ROUND(((ph.old_price - ph.new_price) / ph.old_price) * 100) as discount_percentage,
               'discount' as notification_type
        FROM price_history ph
        JOIN cars c ON ph.car_id = c.id
        WHERE ph.car_id IN ($fav_ids_str) 
        AND ph.new_price < ph.old_price
        AND (c.status IS NULL OR c.status = 'active')
        AND ph.changed_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY ph.changed_at DESC
    ");
    
    while ($notif = $discount_check->fetch_assoc()) {
        // Check if user has seen this notification
        $seen_check = $conn->query("SELECT * FROM user_notifications WHERE user_email='$user_email' AND car_id='{$notif['id']}' AND notification_type='discount' AND is_read=1");
        $is_read = $seen_check->num_rows > 0;
        
        $notifications[] = [
            'id' => $notif['id'],
            'name' => $notif['name'],
            'type' => 'discount',
            'message' => "🎉 {$notif['name']} is now on sale! -{$notif['discount_percentage']}% OFF!",
            'old_price' => $notif['old_price'],
            'new_price' => $notif['new_price'],
            'date' => $notif['changed_at'],
            'is_read' => $is_read
        ];
        if (!$is_read) $unread_count++;
    }
    
    // Check for sold favorited cars
    $sold_check = $conn->query("
        SELECT id, name, status, updated_at
        FROM cars 
        WHERE id IN ($fav_ids_str) 
        AND status = 'sold'
        AND updated_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY updated_at DESC
    ");
    
    while ($notif = $sold_check->fetch_assoc()) {
        $seen_check = $conn->query("SELECT * FROM user_notifications WHERE user_email='$user_email' AND car_id='{$notif['id']}' AND notification_type='sold' AND is_read=1");
        $is_read = $seen_check->num_rows > 0;
        
        $notifications[] = [
            'id' => $notif['id'],
            'name' => $notif['name'],
            'type' => 'sold',
            'message' => "🔴 {$notif['name']} has been sold! Check out other similar cars.",
            'date' => $notif['updated_at'],
            'is_read' => $is_read
        ];
        if (!$is_read) $unread_count++;
    }
}

// Mark notification as read when clicked
if (isset($_POST['mark_read'])) {
    $car_id = (int)$_POST['car_id'];
    $type = $conn->real_escape_string($_POST['type']);
    $conn->query("INSERT INTO user_notifications (user_email, car_id, notification_type, is_read) 
                  VALUES ('$user_email', $car_id, '$type', 1) 
                  ON DUPLICATE KEY UPDATE is_read=1, read_at=NOW()");
    exit(json_encode(['success' => true]));
}

// Mark all as read
if (isset($_POST['mark_all_read'])) {
    foreach ($notifications as $notif) {
        $conn->query("INSERT INTO user_notifications (user_email, car_id, notification_type, is_read) 
                      VALUES ('$user_email', '{$notif['id']}', '{$notif['type']}', 1) 
                      ON DUPLICATE KEY UPDATE is_read=1, read_at=NOW()");
    }
    exit(json_encode(['success' => true]));
}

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
<link rel="stylesheet" href="user_page.css">
</head>
<body data-has-active-filters="<?= $has_active_filters ? 'true' : 'false' ?>">

<div class="navbar">
    <div class="nav-left">
        <div class="nav-logo-wrap">
            <img src="assets/logo.jpeg" alt="BML">
        </div>
        <span class="nav-brand">BML Cars</span>
    </div>

    <form method="GET" class="nav-filters" id="mainFilterForm" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <div class="search-wrapper">
            <span class="search-icon">🔍</span>
            <input type="text" name="search" class="modern-search" placeholder="Find your dream car..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" id="searchInput" autocomplete="off">
            <button type="button" class="clear-search" id="clearSearchBtn" aria-label="Clear">✕</button>
        </div>
        <button type="submit" class="btn-filter">Search</button>
        <button type="button" id="toggleFilterBtn" class="toggle-filter-btn <?= $panel_open ? 'active' : '' ?>">
            <span>⚙️</span> Filters
            <?php if ($has_active_filters): ?>
                <span class="active-filter-badge">Active</span>
            <?php endif; ?>
        </button>
        
       
        <button type="button" id="clear-filters" class="btn-reset">Reset</button>
    </form>

    <div class="nav-right" style="display: flex; gap: 18px; align-items: center;">
        <?php if ($is_logged_in): ?>
            <!-- Notification Bell -->
            <div class="notification-container">
                <button class="notification-bell" id="notificationBell">
                    🔔
                    <?php if($unread_count > 0): ?>
                        <span class="notification-badge"><?= $unread_count; ?></span>
                    <?php endif; ?>
                </button>
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">
                        <h3>🔔 Notifications</h3>
                        <?php if($unread_count > 0): ?>
                            <button class="mark-all-read" onclick="markAllRead()">Mark all as read</button>
                        <?php endif; ?>
                    </div>
                    <div class="notification-list" id="notificationList">
                        <?php if(count($notifications) > 0): ?>
                            <?php foreach($notifications as $notif): ?>
                                <div class="notification-item <?= !$notif['is_read'] ? 'unread' : ''; ?>" onclick="markAsRead(<?= $notif['id']; ?>, '<?= $notif['type']; ?>', this)">
                                    <div class="notification-message"><?= htmlspecialchars($notif['message']); ?></div>
                                    <div class="notification-time"><?= date('M d, H:i', strtotime($notif['date'])); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="notification-empty">
                                <div>🔔</div>
                                <p>No new notifications</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <a href="logout.php" class="nav-auth-link">🚪 Logout</a>
        <?php else: ?>
            <a href="index.php" class="nav-auth-link">🔐 Login</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($discount_notification && (!isset($_COOKIE['discount_notif_closed']) || $_COOKIE['discount_notif_closed'] != '1')): ?>
<div class="notification-banner" id="discountNotification">
    <div class="message">
        <span>🎉</span>
        <?= htmlspecialchars($discount_notification); ?>
    </div>
    <button class="close-notif" onclick="closeNotification()">✕ Dismiss</button>
</div>
<?php endif; ?>

<div id="filterPanel" class="filter-panel <?= $panel_open ? 'show' : '' ?>">
    <div class="filter-row">
        <div class="filter-group">
            <label>💰 MIN PRICE (€)</label>
            <input type="number" name="min_price" form="mainFilterForm" placeholder="0" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
        </div>
        <div class="filter-group">
            <label>💰 MAX PRICE (€)</label>
            <input type="number" name="max_price" form="mainFilterForm" placeholder="Any" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
        </div>
        <div class="filter-group">
            <label>⭐ FAVORITES</label>
            <select name="filter_favorite" form="mainFilterForm">
                <option value="all" <?= ($filter_favorite === 'all') ? 'selected' : ''; ?>>All Cars</option>
                <option value="fav" <?= ($filter_favorite === 'fav') ? 'selected' : ''; ?>>❤️ Only Favorites</option>
            </select>
        </div>
        <div class="filter-group">
            <label>📊 SORT BY</label>
            <select name="sort_by" form="mainFilterForm">
                <option value="newest" <?= ($sort_by === 'newest') ? 'selected' : ''; ?>>Newest First</option>
                <option value="price-asc" <?= ($sort_by === 'price-asc') ? 'selected' : ''; ?>>Price: Low → High</option>
                <option value="price-desc" <?= ($sort_by === 'price-desc') ? 'selected' : ''; ?>>Price: High → Low</option>
            </select>
        </div>
    </div>
    <div class="status-filters">
        <a href="javascript:void(0)" onclick="setStatusFilter('all')" class="status-badge all <?= ($filter === 'all') ? 'active' : ''; ?>">🚗 All Cars</a>
        <a href="javascript:void(0)" onclick="setStatusFilter('active')" class="status-badge active <?= ($filter === 'active') ? 'active-status' : ''; ?>">🟢 Active</a>
        <a href="javascript:void(0)" onclick="setStatusFilter('sold')" class="status-badge sold <?= ($filter === 'sold') ? 'active-status' : ''; ?>">🔴 Sold</a>
    </div>
</div>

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

<footer class="footer">
    <div class="footer-content">
        <div class="footer-brand">
            <img src="assets/logo.jpeg" alt="logo">
            <strong>BML Cars</strong>
            <p>Premium car marketplace</p>
        </div>
        <div class="footer-socials">
            <a href="https://www.instagram.com/lentiukaj/" target="_blank" class="footer-social-link">📷</a>
            <a href="https://www.tiktok.com/@bml.cars0" target="_blank" class="footer-social-link">🎵</a>
            <a href="https://wa.me/38349727260" target="_blank" class="footer-social-link">💬</a>
        </div>
    </div>
    <div class="footer-bottom">&copy; 2026 BML Cars. All rights reserved.</div>
</footer>

<script src="user_page.js"></script>

<!-- Compare Modal -->
<div class="compare-modal-overlay" id="compareModalOverlay">
    <div class="compare-modal">
        <div class="compare-modal-header">
            <h2>🔍 Side-by-Side Comparison</h2>
            <button class="compare-close-btn" onclick="closeCompareModal()">&times;</button>
        </div>
        <div id="compareModalBody"></div>
    </div>
</div>

<!-- Compare Floating Bar -->
<div class="compare-bar" id="compareBar">
    <span class="compare-bar-label">Compare</span>
    <div class="compare-pills" id="comparePills"></div>
    <div class="compare-bar-actions">
        <button class="btn-compare" id="btnOpenCompare" onclick="openCompareModal()" disabled>Compare →</button>
        <button class="btn-clear-compare" onclick="clearCompare()">Clear</button>
    </div>
</div>
</body>
</html>

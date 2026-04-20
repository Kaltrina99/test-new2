<?php
require_once 'config.php';
session_start();

$id = (int)$_GET['id'];

$car = $conn->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();

// If car not found, redirect to homepage
if (!$car) {
    header("Location: index.php");
    exit();
}

// Handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $user_email = $_SESSION['email'] ?? null;
    if (!$user_email) {
        echo json_encode(['success' => false]);
        exit();
    }
    
    if (isset($_POST['mark_read'])) {
        $car_id = (int)$_POST['car_id'];
        $type = $conn->real_escape_string($_POST['type']);
        $conn->query("INSERT INTO user_notifications (user_email, car_id, notification_type, is_read) VALUES ('$user_email', $car_id, '$type', 1) ON DUPLICATE KEY UPDATE is_read=1");
        echo json_encode(['success' => true]);
        exit();
    }
    
    if (isset($_POST['mark_all_read'])) {
        $conn->query("INSERT INTO user_notifications (user_email, car_id, notification_type, is_read) SELECT '$user_email', car_id, notification_type, 1 FROM user_notifications WHERE user_email='$user_email' AND is_read=0 ON DUPLICATE KEY UPDATE is_read=1");
        echo json_encode(['success' => true]);
        exit();
    }
    
    echo json_encode(['success' => false]);
    exit();
}

$user_email = $_SESSION['email'] ?? null;
$user_name = $_SESSION['name'] ?? null;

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
            'message' => "🎉 {$notif['name']} is now {$notif['discount_percentage']}% off!",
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

$images = $conn->query("SELECT image FROM car_images WHERE car_id=$id");

$imgs = [];
while($i = $images->fetch_assoc()){
    $imgs[] = $i['image'];
}

// Check if car is sold
$is_sold = ($car['status'] ?? 'active') === 'sold';

// Increment view count (track unique views per session/user)
if (!isset($_SESSION['viewed_cars'])) {
    $_SESSION['viewed_cars'] = [];
}

if (!in_array($id, $_SESSION['viewed_cars'])) {
    $_SESSION['viewed_cars'][] = $id;
    $conn->query("UPDATE cars SET view_count = view_count + 1 WHERE id=$id");
    
    // Optional: Log individual views for detailed analytics
    $user_email_session = $_SESSION['email'] ?? 'guest';
    $user_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $conn->query("INSERT INTO car_views (car_id, user_email, user_ip) VALUES ($id, '$user_email_session', '$user_ip')");
}

// Check if current user has favorited this car (user-specific)
$is_favorited = false;
$favorite_button_text = "Add to Favorites";
$favorite_button_class = "outline";

if (isset($_SESSION['email'])) {
    $user_email_esc = $conn->real_escape_string($_SESSION['email']);
    $fav_check = $conn->query("SELECT 1 FROM favorites WHERE user_email='$user_email_esc' AND car_id=$id LIMIT 1")->fetch_assoc();
    if ($fav_check) {
        $is_favorited = true;
        $favorite_button_text = "❤️ Remove from Favorites";
        $favorite_button_class = "primary";
    }
}

// WhatsApp contact message (phone must be in international format without +)
$wa_phone = '38349727260';
$wa_message = rawurlencode("Hello, I'm interested in " . ($car['name'] ?? '') . " (Model: " . ($car['model'] ?? '') . "). Is it available?");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Details - <?= htmlspecialchars($car['name']); ?></title>
    <link rel="stylesheet" href="car_details.css">
</head>
<body data-images='<?= json_encode($imgs); ?>'>

<div class="navbar">
    <div class="nav-left">
        <img src="assets/logo.jpeg" alt="BML">
        <b>BML Cars</b>
    </div>

    <div class="nav-right">
        <?php if ($user_email): ?>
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
            <span style="color: white; font-weight: 600;">Welcome, <?= htmlspecialchars($user_email); ?>!</span>
            <a href="logout.php" style="text-decoration: none; font-weight: 600; color:white">🚪 Logout</a>
        <?php else: ?>
            <a href="login.php" style="text-decoration: none; font-weight: 600; color:white">🔐 Login</a>
        <?php endif; ?>
    </div>
</div>

<main class="container container-details">
    <!-- Modal overlay: details shown as popup -->
    <div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true">
        <div class="modal" role="document">
            <button class="modal-close" id="modalClose" aria-label="Close">×</button>

            <section class="card detail-card modal-body">
                <div class="gallery">
                    <div class="media carousel">
                        <button class="btn-circle btn-prev" aria-label="Previous">‹</button>
                        <img id="slide" src="uploads/<?= htmlspecialchars($imgs[0] ?? 'placeholder.png'); ?>" alt="<?= htmlspecialchars($car['name']); ?>">
                        <button class="btn-circle btn-next" aria-label="Next">›</button>
                        <div class="badge price"><?= htmlspecialchars($car['price']); ?> €</div>
                    </div>

                    <div class="thumbs" id="thumbs">
                        <?php foreach($imgs as $k => $img): ?>
                            <button class="thumb" data-index="<?= $k; ?>">
                                <img src="uploads/<?= htmlspecialchars($img); ?>" alt="thumb">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <aside class="details-panel">
                    <h1 class="title"><?= htmlspecialchars($car['name']); ?></h1>
                    
                    <!-- View and Favorite Badges -->
                    <div style="display: flex; gap: 10px; margin-bottom: 12px;">
                        <span style="background: #f0f9ff; color: #0ea5a4; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">👀 <?= ($car['view_count'] ?? 0); ?> Views</span>
                        <span style="background: #fce7f3; color: #db2777; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">❤️ <?= ($car['favorite_count'] ?? 0); ?> Favorites</span>
                        <?php if($is_sold): ?>
                            <span style="background: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">❌ SOLD</span>
                        <?php endif; ?>
                    </div>
                    
                    <table class="details-table">
                        <tr>
                            <td><strong>Model</strong></td>
                            <td><?= htmlspecialchars($car['model']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Year</strong></td>
                            <td><?= htmlspecialchars($car['year']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Fuel Type</strong></td>
                            <td><?= htmlspecialchars($car['fuel_type'] ?? 'Gasoline'); ?> 🚗</td>
                        </tr>
                    </table>
                    <p class="description"><?= nl2br(htmlspecialchars($car['description'])); ?></p>

                    <div class="actions">
                        <?php if($is_sold): ?>
                            <div style="background: #fef2f2; border: 2px solid #dc2626; border-radius: 10px; padding: 16px; text-align: center; margin-bottom: 16px;">
                                <p style="color: #991b1b; font-size: 18px; font-weight: 700; margin: 0;">❌ This Car Has Been Sold</p>
                                <p style="color: #6b7280; font-size: 13px; margin: 8px 0 0 0;">This vehicle is no longer available for purchase.</p>
                            </div>
                        <?php else: ?>
                            <a href="https://wa.me/<?= $wa_phone ?>?text=<?= $wa_message ?>" class="btn primary" target="_blank" rel="noopener">Contact Seller</a>
                        <?php endif; ?>
                        
                        <?php $retUrl = urlencode('car_details.php?id=' . $id); ?>
                        <?php if (isset($_SESSION['email'])): ?>
                            <button id="favBtn" class="btn <?= $favorite_button_class; ?>" data-car-id="<?= $id; ?>" data-favorited="<?= $is_favorited ? 'true' : 'false'; ?>" style="cursor: pointer; border: none; background: inherit; padding: 10px 14px; border-radius: 10px; color: black;" onclick="toggleFavorite(event)">
                                <?= $favorite_button_text; ?>
                            </button>
                        <?php else: ?>
                            <a href="login_register.php" class="btn outline">Login to Add Favorites</a>
                        <?php endif; ?>
                    </div>
                </aside>
            </section>
        </div>
    </div>
</main>

<script src="car_details.js"></script>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-brand">
            <img src="assets/logo.jpeg" alt="BML Cars Logo">
            <strong>BML Cars</strong>
            <p class="footer-text">Premium car marketplace</p>
        </div>
        
        <div class="footer-socials">
            <a href="https://www.instagram.com/lentiukaj/" target="_blank" rel="noopener" class="footer-social-link" title="Instagram">📷</a>
            <a href="https://www.tiktok.com/@bml.cars0" target="_blank" rel="noopener" class="footer-social-link" title="TikTok">🎵</a>
            <a href="https://wa.me/38349727260" target="_blank" rel="noopener" class="footer-social-link" title="WhatsApp">💬</a>
        </div>
    </div>
    
    <div class="footer-bottom">
        <p>&copy; 2026 BML Cars. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
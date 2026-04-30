<?php
require_once 'config.php';
require_once 'includes/notification_service.php';
session_start();

$id = (int)$_GET['id'];

$car = $conn->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();

// If car not found, redirect to homepage
if (!$car) {
    header("Location: index.php");
    exit();
}

$user_email = $_SESSION['email'] ?? null;
$user_name = $_SESSION['name'] ?? null;

$fav_ids = get_favorite_car_ids($conn, $user_email);
[$notifications, $unread_count] = build_user_notifications($conn, $user_email, $fav_ids);
handle_notification_actions($conn, $user_email, $notifications);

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
    $user_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $conn->query("INSERT INTO car_views (car_id, user_ip) VALUES ($id, '$user_ip')");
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
    <link rel="stylesheet" href="css/car_details.css">
</head>
<body data-images='<?= json_encode($imgs); ?>'>

<?php include __DIR__ . '/components/details_navbar.php'; ?>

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

                    <!-- Stat chips -->
                    <div class="stat-chips">
                        <span id="viewCountBadge" class="chip chip-views">👀 <?= ($car['view_count'] ?? 0); ?> Views</span>
                        <span id="favoriteCountBadge" class="chip chip-fav">❤️ <?= ($car['favorite_count'] ?? 0); ?> Saved</span>
                        <?php if($is_sold): ?>
                            <span class="chip chip-sold">❌ SOLD</span>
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
                        <?php if (!empty($car['transmission'])): ?>
                        <tr>
                            <td><strong>Transmission</strong></td>
                            <td><?= htmlspecialchars($car['transmission']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($car['mileage'])): ?>
                        <tr>
                            <td><strong>Mileage</strong></td>
                            <td><?= number_format((int)$car['mileage'], 0, ',', '.'); ?> km</td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($car['color'])): ?>
                        <tr>
                            <td><strong>Color</strong></td>
                            <td><?= htmlspecialchars($car['color']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    <p class="description"><?= nl2br(htmlspecialchars($car['description'])); ?></p>

                    <div class="actions">
                        <?php if($is_sold): ?>
                            <div class="sold-notice">
                                <p>❌ This Car Has Been Sold</p>
                                <p>This vehicle is no longer available for purchase.</p>
                            </div>
                        <?php else: ?>
                            <a href="https://wa.me/<?= $wa_phone ?>?text=<?= $wa_message ?>" class="btn primary" target="_blank" rel="noopener">Contact Seller</a>
                        <?php endif; ?>
                        
                        <?php $retUrl = urlencode('car_details.php?id=' . $id); ?>
                        <?php if (isset($_SESSION['email'])): ?>
                            <button id="favBtn" class="btn outline" data-car-id="<?= $id; ?>" data-favorited="<?= $is_favorited ? 'true' : 'false'; ?>" onclick="toggleFavorite(event)">
                                <?= $favorite_button_text; ?>
                            </button>
                        <?php else: ?>
                            <a href="index.php" class="btn outline">Login to Add Favorites</a>
                        <?php endif; ?>
                    </div>
                </aside>
            </section>
        </div>
    </div>
</main>

<script src="js/car_details.js"></script>

<?php include __DIR__ . '/components/details_footer.php'; ?>

</body>
</html>
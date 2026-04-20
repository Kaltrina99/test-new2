<?php
/**
 * AJAX Favorite Toggle Handler
 * Handles per-user favorite toggling with proper JSON response
 */
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Get parameters
$car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : 0;
$user_email = $conn->real_escape_string($_SESSION['email']);

if (!$car_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid car ID']);
    exit();
}

// Check if this specific user has this car favorited
$check = $conn->query("SELECT id FROM favorites WHERE user_email='$user_email' AND car_id=$car_id LIMIT 1");
$exists = $check->fetch_assoc();

$is_favorited = false;
$message = '';

if ($exists) {
    // Remove from favorites
    $conn->query("DELETE FROM favorites WHERE user_email='$user_email' AND car_id=$car_id");
    $conn->query("UPDATE cars SET favorite_count = GREATEST(favorite_count - 1, 0) WHERE id=$car_id");
    $is_favorited = false;
    $message = 'Removed from favorites';
} else {
    // Add to favorites
    $conn->query("INSERT INTO favorites (user_email, car_id) VALUES ('$user_email', $car_id)");
    $conn->query("UPDATE cars SET favorite_count = favorite_count + 1 WHERE id=$car_id");
    $is_favorited = true;
    $message = 'Added to favorites';
}

// Get updated favorite count
$car = $conn->query("SELECT favorite_count FROM cars WHERE id=$car_id")->fetch_assoc();

echo json_encode([
    'success' => true,
    'is_favorited' => $is_favorited,
    'message' => $message,
    'favorite_count' => (int)$car['favorite_count'],
    'button_text' => $is_favorited ? '❤️ Remove from Favorites' : '🤍 Add to Favorites',
    'button_class' => $is_favorited ? 'primary' : 'outline'
]);
?>

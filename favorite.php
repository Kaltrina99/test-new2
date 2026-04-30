<?php
session_start();
require_once 'config.php';

$email = $_SESSION['email'] ?? null;
$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : 0;
$return = isset($_GET['return']) ? $_GET['return'] : 'user_page.php';

if (!$email) {
	header('Location: index.php');
	exit();
}

if (!$car_id) {
    header('Location: ' . $return);
    exit();
}

$email_esc = $conn->real_escape_string($email);
$car_id_int = (int)$car_id;

// Toggle: if exists -> remove, else add
$exists = $conn->query("SELECT 1 FROM favorites WHERE user_email='".$email_esc."' AND car_id=$car_id_int LIMIT 1")->fetch_assoc();

if ($exists) {
	$conn->query("DELETE FROM favorites WHERE user_email='".$email_esc."' AND car_id=$car_id_int");
	// Decrement favorite count
	$conn->query("UPDATE cars SET favorite_count = GREATEST(favorite_count - 1, 0) WHERE id=$car_id_int");
} else {
	$conn->query("INSERT INTO favorites (user_email, car_id) VALUES ('".$email_esc."', $car_id_int)");
	// Increment favorite count
	$conn->query("UPDATE cars SET favorite_count = favorite_count + 1 WHERE id=$car_id_int");
}

header('Location: ' . $return);
exit();
?>
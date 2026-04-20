<?php
header('Content-Type: application/json');
require_once 'config.php';

$id = (int)$_GET['id'];

$car = $conn->query("SELECT * FROM cars WHERE id = $id")->fetch_assoc();
$images = $conn->query("SELECT id, image FROM car_images WHERE car_id = $id ORDER BY id ASC");

$image_list = [];
while($img = $images->fetch_assoc()) {
    $image_list[] = $img;
}

if ($car) {
    echo json_encode([
        'success' => true,
        'car' => $car,
        'images' => $image_list
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Car not found'
    ]);
}
?>
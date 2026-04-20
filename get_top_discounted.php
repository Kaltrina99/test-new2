<?php
require_once 'config.php';
header('Content-Type: application/json');

$result = $conn->query("
    SELECT DISTINCT c.name, ph.discount_percentage
    FROM price_history ph
    JOIN cars c ON ph.car_id = c.id
    WHERE ph.discount_percentage > 0
    ORDER BY ph.discount_percentage DESC
    LIMIT 5
");

$names = [];
$discounts = [];

while($row = $result->fetch_assoc()) {
    $names[] = $row['name'];
    $discounts[] = round($row['discount_percentage']);
}

echo json_encode([
    'names' => $names,
    'discounts' => $discounts
]);
?>
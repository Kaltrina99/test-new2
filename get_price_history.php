<?php
require_once 'config.php';
header('Content-Type: application/json');

$car_id = (int)$_GET['car_id'];
$result = $conn->query("
    SELECT * FROM price_history 
    WHERE car_id = $car_id 
    ORDER BY changed_at DESC
");

$history = [];
while($row = $result->fetch_assoc()) {
    $history[] = $row;
}

echo json_encode($history);
?>
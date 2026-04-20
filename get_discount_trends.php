<?php
require_once 'config.php';
header('Content-Type: application/json');

$result = $conn->query("
    SELECT DATE(changed_at) as date, 
           COUNT(*) as discount_count,
           AVG(discount_percentage) as avg_discount
    FROM price_history 
    WHERE discount_amount > 0 AND changed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(changed_at)
    ORDER BY date ASC
");

$dates = [];
$discount_counts = [];
$avg_discounts = [];

while($row = $result->fetch_assoc()) {
    $dates[] = $row['date'];
    $discount_counts[] = (int)$row['discount_count'];
    $avg_discounts[] = round($row['avg_discount'], 1);
}

echo json_encode([
    'dates' => $dates,
    'discount_counts' => $discount_counts,
    'avg_discounts' => $avg_discounts
]);
?>
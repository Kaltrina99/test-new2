<?php
session_start();
require_once 'config.php';

// Admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Must have pending contract data stored by mark_as_sold handler
if (!isset($_SESSION['pending_contract'])) {
    header("Location: admin_page.php?tab=cars");
    exit();
}

require_once 'includes/generate_contract.php';

$data = $_SESSION['pending_contract'];
unset($_SESSION['pending_contract']);

$car_id   = (int)$data['car_id'];
$car_info = $conn->query("SELECT * FROM cars WHERE id=$car_id")->fetch_assoc();

if (!$car_info) {
    header("Location: admin_page.php?tab=cars");
    exit();
}

generateContract(
    $car_info,
    $data['customer_name'],
    $data['customer_email'],
    $data['customer_phone'],
    $conn
);

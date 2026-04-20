<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "users_db";

$conn = new mysqli($host, $user, $password, $db);

if ($conn->connect_error) {
    die("DB Error: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
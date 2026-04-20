<?php
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
?>
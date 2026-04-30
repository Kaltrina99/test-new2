<?php
session_start();

// Only works if we are currently impersonating
if (!isset($_SESSION['_admin_backup'])) {
    header("Location: index.php");
    exit();
}

// Restore the original admin session
$backup = $_SESSION['_admin_backup'];
$_SESSION['name']  = $backup['name'];
$_SESSION['email'] = $backup['email'];
$_SESSION['role']  = $backup['role'];
unset($_SESSION['_admin_backup']);

header("Location: admin_page.php?tab=users");
exit();

<?php
// ONE-TIME ADMIN SETUP SCRIPT
// Visit this page once in your browser, then DELETE the file.
// URL: http://localhost/bmlcars/create_admin.php

require_once 'config.php';

$email    = 'admin@bmlcars.local';
$password = 'Admin@123';
$name     = 'Administrator';
$hash     = password_hash($password, PASSWORD_DEFAULT);

// Delete any existing admin with this email, then re-insert with a fresh hash
$conn->query("DELETE FROM users WHERE email = '$email'");
$conn->query("INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$hash', 'admin')");

if ($conn->affected_rows === 1) {
    echo '<h2 style="font-family:sans-serif;color:green;">✅ Admin account created!</h2>';
    echo '<p style="font-family:sans-serif;">Email: <strong>' . $email . '</strong><br>Password: <strong>' . $password . '</strong></p>';
    echo '<p style="font-family:sans-serif;color:red;"><strong>Delete this file (create_admin.php) immediately after logging in.</strong></p>';
    echo '<a href="index.php" style="font-family:sans-serif;">→ Go to Login</a>';
} else {
    echo '<h2 style="font-family:sans-serif;color:red;">❌ Failed: ' . $conn->error . '</h2>';
}
?>

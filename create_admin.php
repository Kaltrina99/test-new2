<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require_once 'config.php';

$email = trim(getenv('BML_ADMIN_EMAIL') ?: '');
$password = getenv('BML_ADMIN_PASSWORD');
$name = trim(getenv('BML_ADMIN_NAME') ?: 'Administrator');
$name_length = preg_match_all('/./us', $name);

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === false || strlen($password) < 12 || $name === '' || $name_length === false || $name_length > 120 || strlen($email) > 190) {
    fwrite(STDERR, "Set valid BML_ADMIN_EMAIL and BML_ADMIN_PASSWORD (at least 12 characters), and an optional BML_ADMIN_NAME.\n");
    exit(1);
}

$check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->bind_param('s', $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    fwrite(STDERR, "An account with that email already exists; no changes were made.\n");
    $check->close();
    exit(1);
}

$check->close();
$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'admin';
$insert = $conn->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
$insert->bind_param('ssss', $name, $email, $hash, $role);
$insert->execute();
$insert->close();

fwrite(STDOUT, "Administrator account created successfully.\n");

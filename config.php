<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('BML_DB_HOST');
$user = getenv('BML_DB_USER');
$password = getenv('BML_DB_PASSWORD');
$db = getenv('BML_DB_NAME');

$host = $host === false ? 'localhost' : $host;
$user = $user === false ? 'root' : $user;
$password = $password === false ? '' : $password;
$db = $db === false ? 'users_db' : $db;

try {
    $conn = new mysqli($host, $user, $password, $db);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to connect to the database. Check the BML_DB_* configuration.');
}

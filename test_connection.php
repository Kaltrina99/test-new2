<?php
echo "Testing MySQL connection...\n";
$conn = new mysqli('localhost', 'root', '', 'users_db');

if ($conn->connect_error) {
    echo "ERROR: " . $conn->connect_error;
    exit(1);
} else {
    echo "SUCCESS: Connected to MySQL!\n";
    
    // Test query
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Users in database: " . $row['count'] . "\n";
    }
    
    $conn->close();
    exit(0);
}
?>

<?php
$host = "localhost";
$username = "root";
$password = "";  // usually empty on XAMPP
$database = "pc_parts_shop";  // your database name

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed: " . $conn->connect_error
    ]));
}
?>

<?php
header('Content-Type: application/json');
require 'db.php';

// Get POST data
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// Simple validation
if (!$username || !$password) {
    echo json_encode([
        "success" => false,
        "message" => "Username and password are required."
    ]);
    exit;
}

// Prepare SQL statement to prevent SQL injection
$stmt = $conn->prepare("SELECT id, username, password, email, full_name, is_admin FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // For now, assuming password is stored in plain text (NOT RECOMMENDED), so check directly
    if ($password === $user['password']) {
        echo json_encode([
            "success" => true,
            "username" => $user['username'],
            "is_admin" => $user['is_admin']
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Invalid password."
        ]);
    }
} else {
    echo json_encode([
        "success" => false,
        "message" => "User not found."
    ]);
}

$stmt->close();
$conn->close();
?>

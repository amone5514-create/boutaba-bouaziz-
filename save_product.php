<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "pc_parts_shop");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => $conn->connect_error]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "error" => "No JSON received"]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO products (name, category, price, specs, img_text, color1, color2)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "ssdssss",
    $data['name'],
    $data['category'],
    $data['price'],
    $data['specs'],
    $data['imgText'],
    $data['color1'],
    $data['color2']
);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $stmt->error]);
}

$stmt->close();
$conn->close();

<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
require 'db.php';  // adjust path if needed

header('Content-Type: application/json');
require 'db.php';

// Get JSON POST data
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data received']);
    exit;
}
file_put_contents('debug.log', "Order data: " . print_r($data, true) . "\n", FILE_APPEND);


if (!$data || !isset($data['items']) || !is_array($data['items']) || count($data['items']) === 0) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty or invalid']);
    exit;
}

// Optional: Get customer info if you want (name, email)
$customer_name = isset($data['customer_name']) ? trim($data['customer_name']) : null;
$customer_email = isset($data['customer_email']) ? trim($data['customer_email']) : null;

// Insert order
$stmt = $conn->prepare("INSERT INTO orders (customer_name, customer_email) VALUES (?, ?)");
$stmt->bind_param("ss", $customer_name, $customer_email);
$stmt->execute();
$order_id = $stmt->insert_id;

// Insert order items
foreach ($data['items'] as $item) {
    $product_name = $item['name'];
    $product_price = $item['price'];
    $quantity = $item['quantity'];

    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_name, product_price, quantity) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isdi", $order_id, $product_name, $product_price, $quantity);
    $stmt->execute();
}

echo json_encode(['success' => true, 'message' => 'Order placed successfully', 'order_id' => $order_id]);
?>

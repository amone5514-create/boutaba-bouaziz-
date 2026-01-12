<?php
require_once 'config.php';

// POST - Create new order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    $user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
    $items = isset($data['items']) ? json_encode($data['items']) : '[]';
    $total = isset($data['total']) ? floatval($data['total']) : 0;
    $shipping_address = isset($data['shipping_address']) ? $conn->real_escape_string(json_encode($data['shipping_address'])) : '';
    
    if ($user_id <= 0 || $total <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid order data']);
        exit();
    }
    
    // Generate order number
    $order_number = 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    $sql = "INSERT INTO orders (order_number, user_id, total, items, shipping_address) 
            VALUES ('$order_number', $user_id, $total, '$items', '$shipping_address')";
    
    if ($conn->query($sql)) {
        // Clear user's cart after successful order
        $conn->query("DELETE FROM cart WHERE user_id = $user_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Order created successfully',
            'order_number' => $order_number,
            'order_id' => $conn->insert_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Order failed: ' . $conn->error]);
    }
}

// GET - Get user orders
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    if ($user_id <= 0) {
        echo json_encode([]);
        exit();
    }
    
    $sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC";
    $result = $conn->query($sql);
    
    if (!$result) {
        echo json_encode(['error' => 'Database error']);
        exit();
    }
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    echo json_encode($orders);
}

$conn->close();
?>
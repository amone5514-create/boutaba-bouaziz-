<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET - Get cart items for user
if ($method === 'GET') {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    if ($user_id <= 0) {
        echo json_encode([]);
        exit();
    }
    
    $sql = "SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image_url, p.specs 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = $user_id";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        echo json_encode(['error' => 'Database error']);
        exit();
    }
    
    $items = [];
    $total = 0;
    $total_items = 0;
    
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
        $total += $row['price'] * $row['quantity'];
        $total_items += $row['quantity'];
    }
    
    echo json_encode([
        'items' => $items,
        'total' => $total,
        'total_items' => $total_items
    ]);
}

// POST - Add item to cart
if ($method === 'POST') {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    $user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
    $product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
    $quantity = isset($data['quantity']) ? intval($data['quantity']) : 1;
    
    if ($user_id <= 0 || $product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user or product']);
        exit();
    }
    
    // Check if item already exists in cart
    $check_sql = "SELECT id, quantity FROM cart WHERE user_id = $user_id AND product_id = $product_id";
    $result = $conn->query($check_sql);
    
    if ($result && $result->num_rows > 0) {
        // Update quantity
        $row = $result->fetch_assoc();
        $new_quantity = $row['quantity'] + $quantity;
        $sql = "UPDATE cart SET quantity = $new_quantity WHERE id = " . $row['id'];
    } else {
        // Insert new item
        $sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)";
    }
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Added to cart']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add to cart']);
    }
}

// DELETE - Remove item from cart
if ($method === 'DELETE') {
    parse_str(file_get_contents("php://input"), $data);
    
    $cart_id = isset($data['item_id']) ? intval($data['item_id']) : 0;
    $user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
    
    if ($cart_id > 0) {
        $sql = "DELETE FROM cart WHERE id = $cart_id";
    } elseif ($user_id > 0) {
        $sql = "DELETE FROM cart WHERE user_id = $user_id";
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit();
    }
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Removed from cart']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove']);
    }
}

$conn->close();
?>
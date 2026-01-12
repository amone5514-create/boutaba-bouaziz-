<?php
// process_order.php

header('Content-Type: application/json');

// Database connection
$host = "localhost";
$dbname = "pc_parts_shop";
$user = "root";  // replace with your DB user
$pass = "";      // replace with your DB password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

// Validate customer info
if (empty($data['customer_name']) || empty($data['customer_location']) || empty($data['customer_phone'])) {
    echo json_encode(['success' => false, 'message' => 'Customer info missing']);
    exit;
}

// Validate cart items
if (empty($data['items']) || !is_array($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'No items in cart']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO orders 
        (customer_name, customer_location, customer_phone, product_id, product_name, price, quantity) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");

    foreach ($data['items'] as $item) {
        $stmt->execute([
            $data['customer_name'],
            $data['customer_location'],
            $data['customer_phone'],
            $item['id'],
            $item['name'],
            $item['price'],
            $item['quantity']
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Order saved successfully!',
        'order_id' => $pdo->lastInsertId()
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error saving order: ' . $e->getMessage()]);
}
?>

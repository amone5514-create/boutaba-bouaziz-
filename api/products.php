<?php
require_once 'config.php';

// Handle GET requests (get products)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $category = isset($_GET['category']) ? $_GET['category'] : '';
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    
    $sql = "SELECT * FROM products WHERE 1=1";
    
    if (!empty($category) && $category != 'all') {
        $category = $conn->real_escape_string($category);
        $sql .= " AND category = '$category'";
    }
    
    if (!empty($search)) {
        $search = $conn->real_escape_string($search);
        $sql .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        echo json_encode(['error' => 'Database query failed']);
        exit();
    }
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    echo json_encode($products);
}

// Handle POST requests (add product)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the input
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    // Extract and validate data
    $name = isset($data['name']) ? $conn->real_escape_string($data['name']) : '';
    $category = isset($data['category']) ? $conn->real_escape_string($data['category']) : '';
    $price = isset($data['price']) ? floatval($data['price']) : 0;
    $description = isset($data['description']) ? $conn->real_escape_string($data['description']) : '';
    $specs = isset($data['specs']) ? $conn->real_escape_string($data['specs']) : '';
    $color = isset($data['color']) ? $conn->real_escape_string($data['color']) : '#000000';
    $stock = isset($data['stock']) ? intval($data['stock']) : 0;
    
    // Basic validation
    if (empty($name) || empty($category) || $price <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }
    
    $sql = "INSERT INTO products (name, category, price, description, specs, color, stock) 
            VALUES ('$name', '$category', $price, '$description', '$specs', '$color', $stock)";
    
    if ($conn->query($sql)) {
        $product_id = $conn->insert_id;
        echo json_encode([
            'success' => true,
            'message' => 'Product added successfully',
            'product_id' => $product_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add product: ' . $conn->error]);
    }
}

$conn->close();
?>
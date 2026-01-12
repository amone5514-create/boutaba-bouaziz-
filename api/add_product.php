<?php
require_once 'config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from POST request
    $name = $_POST['name'] ?? '';
    $category = $_POST['category'] ?? '';
    $price = $_POST['price'] ?? 0;
    $specs = $_POST['specs'] ?? '';
    $color1 = $_POST['color1'] ?? '#3b82f6';
    $color2 = $_POST['color2'] ?? '#8b5cf6';
    $imageText = $_POST['imageText'] ?? $name;
    $stock = $_POST['stock'] ?? 10;
    
    if (empty($name) || empty($category) || empty($price) || empty($specs)) {
        echo json_encode([
            'success' => false,
            'message' => 'All fields are required'
        ]);
        exit;
    }
    
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("INSERT INTO products (name, category, price, specs, color1, color2, image_text, stock) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdssssi", $name, $category, $price, $specs, $color1, $color2, $imageText, $stock);
    
    if ($stmt->execute()) {
        $productId = $conn->insert_id;
        
        // Get the newly added product
        $stmt2 = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt2->bind_param("i", $productId);
        $stmt2->execute();
        $result = $stmt2->get_result();
        $newProduct = $result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'message' => 'Product added successfully',
            'product' => $newProduct
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to add product: ' . $conn->error
        ]);
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>
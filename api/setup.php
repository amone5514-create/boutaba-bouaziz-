<?php
// setup.php - Fixed version for PC Parts Shop

$host = "localhost";
$username = "root";
$password = "";

// Create connection without database first
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("MySQL Connection failed: " . $conn->connect_error);
}

echo "<h2>Setting up PC Parts Shop Database</h2>";

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS pc_parts_shop";
if ($conn->query($sql) === TRUE) {
    echo "✅ Database 'pc_parts_shop' created successfully<br>";
} else {
    echo "❌ Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("pc_parts_shop");

// ===== DROP ALL TABLES AND RECREATE THEM =====

// Drop tables in correct order (due to foreign keys)
$tables_to_drop = ['orders', 'cart', 'products', 'users'];
foreach ($tables_to_drop as $table) {
    $conn->query("DROP TABLE IF EXISTS $table");
    echo "🗑️ Table '$table' dropped (if existed)<br>";
}

// Create users table (SIMPLIFIED - FIXED)
$sql = "CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,  -- CHANGED from password_hash
    full_name VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(20),
    country VARCHAR(50),
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Users table created successfully<br>";
} else {
    echo "❌ Error creating users table: " . $conn->error . "<br>";
}

// Create products table
$sql = "CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    category VARCHAR(50) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    description TEXT,
    specs TEXT,
    color VARCHAR(20),
    image_url VARCHAR(500),
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Products table created successfully<br>";
} else {
    echo "❌ Error creating products table: " . $conn->error . "<br>";
}

// Create cart table
$sql = "CREATE TABLE cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    product_id INT,
    quantity INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart_item (user_id, product_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Cart table created successfully<br>";
} else {
    echo "❌ Error creating cart table: " . $conn->error . "<br>";
}

// Create orders table
$sql = "CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    items TEXT NOT NULL,
    shipping_address TEXT,
    status VARCHAR(20) DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Orders table created successfully<br>";
} else {
    echo "❌ Error creating orders table: " . $conn->error . "<br>";
}

// ===== INSERT ADMIN USER =====
$username = "admin";
$email = "admin@pcshop.com";
$password = "admin123";  // Plain text for demo
$full_name = "Admin User";
$is_admin = 1;

// Use the correct column name: 'password' not 'password_hash'
$sql = "INSERT INTO users (username, email, password, full_name, is_admin) 
        VALUES ('$username', '$email', '$password', '$full_name', $is_admin)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Admin user created successfully<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;Username: <strong>admin</strong><br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;Password: <strong>admin123</strong><br>";
} else {
    echo "❌ Error creating admin user: " . $conn->error . "<br>";
}

// ===== INSERT SAMPLE PC PARTS =====
$products = [
    ['Intel Core i9-13900K', 'CPU', 589.99, '16-core 32-thread processor', '3.0GHz base, 5.8GHz boost, 36MB cache', '#0071c5', 'cpu.jpg', 25],
    ['NVIDIA RTX 4090', 'GPU', 1599.99, '24GB GDDR6X graphics card', '16384 CUDA cores, 2.52GHz boost', '#76b900', 'gpu.jpg', 15],
    ['Corsair Vengeance 32GB', 'RAM', 129.99, 'DDR5 6000MHz memory', '32GB (2x16GB) CL36, RGB lighting', '#ff0000', 'ram.jpg', 50],
    ['Samsung 980 Pro 2TB', 'Storage', 169.99, 'PCIe 4.0 NVMe SSD', '2TB, 7000MB/s read, 5100MB/s write', '#1428a0', 'ssd.jpg', 40],
    ['ASUS ROG Strix Z790', 'Motherboard', 399.99, 'LGA1700 ATX motherboard', 'DDR5, PCIe 5.0, WiFi 6E', '#ff6a00', 'mobo.jpg', 20],
    ['Corsair RM850x', 'PSU', 149.99, '850W 80+ Gold PSU', 'Fully modular, 10-year warranty', '#ffd700', 'psu.jpg', 35],
    ['NZXT H7 Flow', 'Case', 139.99, 'Mid-tower ATX case', 'Tempered glass, RGB fans, high airflow', '#ffffff', 'case.jpg', 30],
    ['Noctua NH-D15', 'Cooler', 109.99, 'Dual-tower CPU cooler', '6 heatpipes, 2x140mm fans', '#ff8c00', 'cooler.jpg', 45]
];

$product_count = 0;
foreach ($products as $product) {
    $name = $conn->real_escape_string($product[0]);
    $category = $conn->real_escape_string($product[1]);
    $price = $product[2];
    $desc = $conn->real_escape_string($product[3]);
    $specs = $conn->real_escape_string($product[4]);
    $color = $conn->real_escape_string($product[5]);
    $image = $conn->real_escape_string($product[6]);
    $stock = $product[7];
    
    $sql = "INSERT INTO products (name, category, price, description, specs, color, image_url, stock) 
            VALUES ('$name', '$category', $price, '$desc', '$specs', '$color', '$image', $stock)";
    
    if ($conn->query($sql)) {
        $product_count++;
    }
}

echo "✅ $product_count sample products added<br>";

echo "<br><h3>🎉 Setup Complete!</h3>";
echo "Your site is ready at: <a href='http://localhost/pcpartspro/'>http://localhost/pcpartspro/</a><br>";
echo "Admin login: username: <strong>admin</strong>, password: <strong>admin123</strong><br>";
echo "<br>Test the API:<br>";
echo "- <a href='http://localhost/pcpartspro/api/login.php'>Login API</a><br>";
echo "- <a href='http://localhost/pcpartspro/api/products.php'>Products API</a><br>";

$conn->close();
?>
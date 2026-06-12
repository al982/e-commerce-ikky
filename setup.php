<?php
/**
 * Setup Script - ElektroMart
 * Initializes the database and creates default data
 * Run this once: http://localhost/projek%20ikky/setup.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'toko_elektronik';

echo "<pre style='font-family:monospace;background:#0a0a0f;color:#00d4ff;padding:20px;border-radius:10px;'>";
echo "⚡ ElektroMart - Database Setup\n";
echo "================================\n\n";

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✅ Database '$dbname' created/exists\n";
    
    // Use database
    $pdo->exec("USE `$dbname`");
    
    // Drop existing tables (in reverse order due to foreign keys)
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("DROP TABLE IF EXISTS order_items");
    $pdo->exec("DROP TABLE IF EXISTS orders");
    $pdo->exec("DROP TABLE IF EXISTS products");
    $pdo->exec("DROP TABLE IF EXISTS categories");
    $pdo->exec("DROP TABLE IF EXISTS users");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✅ Existing tables dropped\n";
    
    // Create Users table
    $pdo->exec("
        CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role ENUM('admin', 'user') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
    echo "✅ Table 'users' created\n";
    
    // Create Categories table
    $pdo->exec("
        CREATE TABLE categories (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            icon VARCHAR(50) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
    echo "✅ Table 'categories' created\n";
    
    // Create Products table
    $pdo->exec("
        CREATE TABLE products (
            id INT PRIMARY KEY AUTO_INCREMENT,
            category_id INT,
            name VARCHAR(200) NOT NULL,
            description TEXT,
            price DECIMAL(12,2) NOT NULL,
            stock INT DEFAULT 0,
            image VARCHAR(255) DEFAULT NULL,
            is_deleted TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");
    echo "✅ Table 'products' created\n";
    
    // Create Orders table
    $pdo->exec("
        CREATE TABLE orders (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            total_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
            customer_name VARCHAR(100),
            customer_phone VARCHAR(20),
            customer_address TEXT,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");
    echo "✅ Table 'orders' created\n";
    
    // Create Order Items table
    $pdo->exec("
        CREATE TABLE order_items (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            price DECIMAL(12,2) NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");
    echo "✅ Table 'order_items' created\n\n";
    
    // ==========================================
    // SEED DATA
    // ==========================================
    echo "📦 Inserting seed data...\n\n";
    
    // Users with proper password hashes
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $userHash = password_hash('user123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@tokoelektronik.com', $adminHash, 'Administrator', 'admin']);
    $stmt->execute(['user', 'user@tokoelektronik.com', $userHash, 'Pengguna Biasa', 'user']);
    echo "✅ Users created (admin/admin123, user/user123)\n";
    
    // Categories
    $catStmt = $pdo->prepare("INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)");
    $categories = [
        ['Smartphone', 'Berbagai pilihan smartphone terbaru dari brand ternama', '📱'],
        ['Laptop', 'Laptop untuk produktivitas, gaming, dan kebutuhan sehari-hari', '💻'],
        ['Audio', 'Headphone, earbuds, dan speaker berkualitas tinggi', '🎧'],
        ['Gaming', 'Console, controller, dan aksesoris gaming', '🎮'],
        ['Aksesoris', 'Charger, kabel, casing, dan aksesoris lainnya', '🔌'],
        ['Smart Home', 'Perangkat smart home untuk rumah pintar Anda', '🏠'],
    ];
    foreach ($categories as $cat) {
        $catStmt->execute($cat);
    }
    echo "✅ 6 categories created\n";
    
    // Products
    $prodStmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
    $products = [
        [1, 'Samsung Galaxy S24 Ultra', 'Smartphone flagship dengan kamera 200MP, S Pen, dan layar Dynamic AMOLED 2X 6.8 inci. Prosesor Snapdragon 8 Gen 3.', 21999000, 15, NULL],
        [1, 'iPhone 15 Pro Max', 'iPhone terbaru dengan chip A17 Pro, kamera 48MP, dan bodi titanium. Layar Super Retina XDR 6.7 inci.', 24999000, 10, NULL],
        [1, 'Xiaomi 14 Pro', 'Smartphone Xiaomi flagship dengan kamera Leica, Snapdragon 8 Gen 3, dan fast charging 120W.', 12999000, 20, NULL],
        [2, 'ASUS ROG Strix G16', 'Laptop gaming dengan RTX 4060, Intel Core i7-13650HX, RAM 16GB, SSD 512GB. Layar 16 inci 165Hz.', 19999000, 8, NULL],
        [2, 'MacBook Air M3', 'Laptop tipis dan ringan dengan chip Apple M3, RAM 8GB, SSD 256GB. Layar Liquid Retina 13.6 inci.', 18499000, 12, NULL],
        [2, 'Lenovo ThinkPad X1 Carbon', 'Laptop bisnis premium dengan Intel Core i7, RAM 16GB, SSD 512GB. Layar 14 inci 2.8K OLED.', 25999000, 5, NULL],
        [3, 'Sony WH-1000XM5', 'Headphone wireless premium dengan noise cancelling terbaik di kelasnya. 30 jam battery life.', 5499000, 25, NULL],
        [3, 'AirPods Pro 2', 'Earbuds Apple dengan Active Noise Cancellation, Adaptive Transparency, dan USB-C charging.', 3999000, 30, NULL],
        [3, 'JBL Charge 5', 'Speaker bluetooth portable tahan air IP67. 20 jam playtime dengan bass yang powerful.', 2199000, 18, NULL],
        [4, 'PlayStation 5 Slim', 'Console gaming terbaru dari Sony dengan SSD ultra cepat dan controller DualSense.', 7999000, 10, NULL],
        [4, 'Nintendo Switch OLED', 'Console hybrid dengan layar OLED 7 inci vibrant. Bisa dimainkan portable atau di TV.', 5499000, 15, NULL],
        [4, 'Xbox Controller Elite Series 2', 'Controller premium Xbox dengan thumbstick adjustable dan trigger locks.', 2799000, 20, NULL],
        [5, 'Anker 65W GaN Charger', 'Charger compact dengan teknologi GaN, 3 port (2 USB-C + 1 USB-A). Daya total 65W.', 599000, 50, NULL],
        [5, 'Samsung T7 SSD 1TB', 'SSD portable super cepat dengan kecepatan baca 1050MB/s. Ukuran sekecil kartu kredit.', 1699000, 35, NULL],
        [6, 'Google Nest Hub 2nd Gen', 'Smart display 7 inci dengan Google Assistant, Sleep Sensing, dan kontrol smart home.', 1499000, 22, NULL],
        [6, 'Xiaomi Robot Vacuum S10+', 'Robot vacuum dan mop dengan navigasi LDS, suction 4000Pa, dan app control.', 4999000, 8, NULL],
        [1, 'OPPO Find X7 Ultra', 'Smartphone dengan quad kamera Hasselblad, Snapdragon 8 Gen 3, dan layar AMOLED 6.82 inci.', 16999000, 12, NULL],
        [2, 'HP Spectre x360', 'Laptop 2-in-1 premium dengan layar OLED 3K, Intel Core Ultra 7, dan desain ultra-slim.', 22999000, 0, NULL],
    ];
    foreach ($products as $prod) {
        $prodStmt->execute($prod);
    }
    echo "✅ 18 products created (including 1 out-of-stock for testing)\n";
    
    // Create uploads directory
    $uploadsDir = __DIR__ . '/uploads';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
        echo "✅ Uploads directory created\n";
    }
    
    echo "\n================================\n";
    echo "🎉 Setup complete! Database is ready.\n\n";
    echo "🔗 Go to: <a href='index.php' style='color:#00ff88'>ElektroMart Homepage</a>\n";
    echo "🔐 Login: <a href='login.php' style='color:#00ff88'>Login Page</a>\n\n";
    echo "📋 Admin: admin / admin123\n";
    echo "👤 User:  user / user123\n";
    echo "</pre>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\n⚠️ Pastikan:\n";
    echo "1. XAMPP MySQL sudah berjalan\n";
    echo "2. Username: root, Password: (kosong)\n";
    echo "</pre>";
}

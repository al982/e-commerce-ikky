<?php
/**
 * Utility Functions
 * Toko Elektronik - Helper functions for product, category, and order operations
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

// ============================================
// PRODUCT FUNCTIONS
// ============================================

/**
 * Get all products with optional filters
 * @param array $filters Associative array of filters (category_id, search, sort, page)
 * @return array Products array and total count
 */
function getProducts($filters = []) {
    $pdo = getDBConnection();
    $where = ['p.is_deleted = 0'];
    $params = [];
    
    // Category filter
    if (!empty($filters['category_id'])) {
        $where[] = 'p.category_id = :category_id';
        $params[':category_id'] = (int)$filters['category_id'];
    }
    
    // Search filter
    if (!empty($filters['search'])) {
        $where[] = '(p.name LIKE :search OR p.description LIKE :search2)';
        $params[':search'] = '%' . $filters['search'] . '%';
        $params[':search2'] = '%' . $filters['search'] . '%';
    }
    
    // Stock filter
    if (isset($filters['in_stock']) && $filters['in_stock']) {
        $where[] = 'p.stock > 0';
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Sort
    $sortOptions = [
        'newest' => 'p.created_at DESC',
        'oldest' => 'p.created_at ASC',
        'price_asc' => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'name_asc' => 'p.name ASC',
        'name_desc' => 'p.name DESC'
    ];
    $sort = $sortOptions[$filters['sort'] ?? 'newest'] ?? 'p.created_at DESC';
    
    // Count total
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereClause");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    // Pagination
    $page = max(1, (int)($filters['page'] ?? 1));
    $offset = ($page - 1) * ITEMS_PER_PAGE;
    
    // Fetch products
    $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE $whereClause 
            ORDER BY $sort 
            LIMIT " . ITEMS_PER_PAGE . " OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    
    return [
        'products' => $products,
        'total' => $total,
        'page' => $page,
        'total_pages' => ceil($total / ITEMS_PER_PAGE)
    ];
}

/**
 * Get single product by ID
 * @param int $id Product ID
 * @return array|false Product data or false
 */
function getProductById($id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.icon AS category_icon 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = :id AND p.is_deleted = 0");
    $stmt->execute([':id' => (int)$id]);
    return $stmt->fetch();
}

/**
 * Create a new product
 * @param array $data Product data
 * @return int|false New product ID or false
 */
function createProduct($data) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image) 
                           VALUES (:category_id, :name, :description, :price, :stock, :image)");
    $result = $stmt->execute([
        ':category_id' => $data['category_id'],
        ':name' => $data['name'],
        ':description' => $data['description'],
        ':price' => $data['price'],
        ':stock' => $data['stock'],
        ':image' => $data['image'] ?? null
    ]);
    return $result ? $pdo->lastInsertId() : false;
}

/**
 * Update an existing product
 * @param int $id Product ID
 * @param array $data Updated product data
 * @return bool Success status
 */
function updateProduct($id, $data) {
    $pdo = getDBConnection();
    $fields = [];
    $params = [':id' => (int)$id];
    
    $allowedFields = ['category_id', 'name', 'description', 'price', 'stock', 'image'];
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $fields[] = "$field = :$field";
            $params[":$field"] = $data[$field];
        }
    }
    
    if (empty($fields)) return false;
    
    $sql = "UPDATE products SET " . implode(', ', $fields) . " WHERE id = :id AND is_deleted = 0";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

/**
 * Soft delete a product
 * @param int $id Product ID
 * @return bool Success status
 */
function softDeleteProduct($id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE products SET is_deleted = 1 WHERE id = :id");
    return $stmt->execute([':id' => (int)$id]);
}

/**
 * Restore a soft-deleted product (undo)
 * @param int $id Product ID
 * @return bool Success status
 */
function restoreProduct($id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE products SET is_deleted = 0 WHERE id = :id");
    return $stmt->execute([':id' => (int)$id]);
}

// ============================================
// CATEGORY FUNCTIONS
// ============================================

/**
 * Get all categories
 * @return array Categories list
 */
function getCategories() {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT c.*, COUNT(p.id) AS product_count 
                        FROM categories c 
                        LEFT JOIN products p ON c.id = p.category_id AND p.is_deleted = 0
                        GROUP BY c.id 
                        ORDER BY c.name");
    return $stmt->fetchAll();
}

/**
 * Get category by ID
 * @param int $id Category ID
 * @return array|false
 */
function getCategoryById($id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id");
    $stmt->execute([':id' => (int)$id]);
    return $stmt->fetch();
}

// ============================================
// ORDER FUNCTIONS
// ============================================

/**
 * Create a new order with transaction handling
 * @param array $orderData Order info
 * @param array $items Array of order items
 * @return int|false Order ID or false
 */
function createOrder($orderData, $items) {
    $pdo = getDBConnection();
    
    try {
        $pdo->beginTransaction();
        
        // Insert order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, customer_name, customer_phone, customer_address, notes) 
                               VALUES (:user_id, :total_price, :customer_name, :customer_phone, :customer_address, :notes)");
        $stmt->execute([
            ':user_id' => $orderData['user_id'] ?? null,
            ':total_price' => $orderData['total_price'],
            ':customer_name' => $orderData['customer_name'],
            ':customer_phone' => $orderData['customer_phone'],
            ':customer_address' => $orderData['customer_address'],
            ':notes' => $orderData['notes'] ?? ''
        ]);
        $orderId = $pdo->lastInsertId();
        
        // Insert order items and update stock
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
                                   VALUES (:order_id, :product_id, :quantity, :price, :subtotal)");
        $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty2");
        
        foreach ($items as $item) {
            // Insert order item
            $itemStmt->execute([
                ':order_id' => $orderId,
                ':product_id' => $item['product_id'],
                ':quantity' => $item['quantity'],
                ':price' => $item['price'],
                ':subtotal' => $item['price'] * $item['quantity']
            ]);
            
            // Update stock
            $stockStmt->execute([
                ':qty' => $item['quantity'],
                ':id' => $item['product_id'],
                ':qty2' => $item['quantity']
            ]);
            
            if ($stockStmt->rowCount() === 0) {
                throw new Exception("Stok tidak mencukupi untuk produk ID: " . $item['product_id']);
            }
        }
        
        $pdo->commit();
        return $orderId;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Order creation failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all orders
 * @return array Orders list
 */
function getOrders($page = 1) {
    $pdo = getDBConnection();
    $offset = ($page - 1) * ITEMS_PER_PAGE;
    $stmt = $pdo->prepare("SELECT o.*, u.username, u.full_name 
                          FROM orders o 
                          LEFT JOIN users u ON o.user_id = u.id 
                          ORDER BY o.created_at DESC 
                          LIMIT " . ITEMS_PER_PAGE . " OFFSET $offset");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Get order details with items
 * @param int $id Order ID
 * @return array|false
 */
function getOrderById($id) {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT o.*, u.username, u.full_name 
                          FROM orders o 
                          LEFT JOIN users u ON o.user_id = u.id 
                          WHERE o.id = :id");
    $stmt->execute([':id' => (int)$id]);
    $order = $stmt->fetch();
    
    if ($order) {
        $itemStmt = $pdo->prepare("SELECT oi.*, p.name AS product_name, p.image 
                                  FROM order_items oi 
                                  JOIN products p ON oi.product_id = p.id 
                                  WHERE oi.order_id = :order_id");
        $itemStmt->execute([':order_id' => $id]);
        $order['items'] = $itemStmt->fetchAll();
    }
    
    return $order;
}

// ============================================
// IMAGE UPLOAD FUNCTION
// ============================================

/**
 * Handle product image upload
 * @param array $file $_FILES array element
 * @return string|false Filename or false on failure
 */
function uploadProductImage($file) {
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    // Check extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return false;
    }
    
    // Create uploads directory if it doesn't exist
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    
    // Generate unique filename
    $filename = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = UPLOAD_DIR . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $filename;
    }
    
    return false;
}

/**
 * Get product image URL with fallback
 * @param string|null $image Image filename
 * @return string Image URL
 */
function getProductImageUrl($image) {
    if ($image && file_exists(UPLOAD_DIR . $image)) {
        return UPLOAD_URL . $image;
    }
    // Return placeholder
    return BASE_URL . '/assets/images/no-image.png';
}

// ============================================
// STATS FUNCTIONS (for Admin Dashboard)
// ============================================

/**
 * Get dashboard statistics
 * @return array Stats data
 */
function getDashboardStats() {
    $pdo = getDBConnection();
    
    $stats = [];
    
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE is_deleted = 0");
    $stats['total_products'] = $stmt->fetchColumn();
    
    // Total categories
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $stats['total_categories'] = $stmt->fetchColumn();
    
    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $stats['total_orders'] = $stmt->fetchColumn();
    
    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE status = 'completed'");
    $stats['total_revenue'] = $stmt->fetchColumn();
    
    // Low stock products (stock <= 5)
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5 AND is_deleted = 0");
    $stats['low_stock'] = $stmt->fetchColumn();
    
    // Out of stock products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0 AND is_deleted = 0");
    $stats['out_of_stock'] = $stmt->fetchColumn();
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $stats['total_users'] = $stmt->fetchColumn();
    
    // Recent orders
    $stmt = $pdo->query("SELECT o.*, u.full_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
    $stats['recent_orders'] = $stmt->fetchAll();
    
    return $stats;
}

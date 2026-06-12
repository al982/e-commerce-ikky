<?php
/**
 * Cart API - ElektroMart
 * Handles AJAX cart operations: add, update, remove, get
 * Returns JSON responses
 */

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Get action
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        handleAddToCart();
        break;
    case 'update':
        handleUpdateCart();
        break;
    case 'remove':
        handleRemoveFromCart();
        break;
    case 'get':
        handleGetCart();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

/**
 * Add product to cart
 */
function handleAddToCart() {
    // Check if user is logged in
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            'success' => false, 
            'message' => 'Silakan login terlebih dahulu untuk membeli produk.',
            'redirect' => BASE_URL . '/login.php'
        ]);
        return;
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    
    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID produk tidak valid']);
        return;
    }
    
    // Check product exists and has stock
    $product = getProductById($productId);
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
        return;
    }
    
    if ($product['stock'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Stok produk habis']);
        return;
    }
    
    // Initialize cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add or update quantity
    if (isset($_SESSION['cart'][$productId])) {
        $newQty = $_SESSION['cart'][$productId]['quantity'] + $quantity;
        if ($newQty > $product['stock']) {
            $newQty = $product['stock'];
        }
        $_SESSION['cart'][$productId]['quantity'] = $newQty;
    } else {
        $_SESSION['cart'][$productId] = [
            'quantity' => min($quantity, $product['stock'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Produk ditambahkan ke keranjang',
        'cart_count' => getCartCount(),
        'cart_total' => getCartTotal()
    ]);
}

/**
 * Update cart item quantity
 */
function handleUpdateCart() {
    // Check if user is logged in
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Sesi Anda telah berakhir. Silakan login kembali.']);
        return;
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    
    if (!isset($_SESSION['cart'][$productId])) {
        echo json_encode(['success' => false, 'message' => 'Produk tidak ada di keranjang']);
        return;
    }
    
    // Check stock
    $product = getProductById($productId);
    if ($product && $quantity > $product['stock']) {
        $quantity = $product['stock'];
    }
    
    $_SESSION['cart'][$productId]['quantity'] = $quantity;
    
    // Build cart items for response
    $cartItems = [];
    foreach ($_SESSION['cart'] as $pid => $item) {
        $p = getProductById($pid);
        if ($p) {
            $cartItems[] = [
                'product_id' => $pid,
                'quantity' => $item['quantity'],
                'price' => $p['price'],
                'subtotal' => $p['price'] * $item['quantity']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'cart_count' => getCartCount(),
        'cart_total' => getCartTotal(),
        'cart_items' => $cartItems
    ]);
}

/**
 * Remove product from cart
 */
function handleRemoveFromCart() {
    $productId = (int)($_POST['product_id'] ?? 0);
    
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Produk dihapus dari keranjang',
        'cart_count' => getCartCount(),
        'cart_total' => getCartTotal()
    ]);
}

/**
 * Get cart contents
 */
function handleGetCart() {
    $cartItems = [];
    $total = 0;
    
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $productId => $item) {
            $product = getProductById($productId);
            if ($product) {
                $subtotal = $product['price'] * $item['quantity'];
                $total += $subtotal;
                $cartItems[] = [
                    'product_id' => $productId,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                    'stock' => $product['stock'],
                    'image' => $product['image']
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'items' => $cartItems,
        'cart_count' => getCartCount(),
        'cart_total' => $total
    ]);
}

/**
 * Helper: Get total cart items count
 */
function getCartCount() {
    $count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $count += $item['quantity'];
        }
    }
    return $count;
}

/**
 * Helper: Get cart total price
 */
function getCartTotal() {
    $total = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $productId => $item) {
            $product = getProductById($productId);
            if ($product) {
                $total += $product['price'] * $item['quantity'];
            }
        }
    }
    return $total;
}

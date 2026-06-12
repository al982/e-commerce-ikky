<?php
/**
 * Beli (Buy/Cart) Page - ElektroMart
 * Shopping cart with quantity management, checkout form, and order total
 * Kategori 7: Barang dipilih berdasarkan jumlah dan nama, total harga ditampilkan
 */

require_once __DIR__ . '/includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('info', 'Silakan login terlebih dahulu untuk mengakses keranjang dan belanja.');
    redirect(BASE_URL . '/login.php');
}

// Initialize cart in session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle checkout form submission
$checkoutError = '';
$checkoutSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $customerName = sanitize($_POST['customer_name'] ?? '');
    $customerPhone = sanitize($_POST['customer_phone'] ?? '');
    $customerAddress = sanitize($_POST['customer_address'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate
    if (empty($customerName) || empty($customerPhone) || empty($customerAddress)) {
        $checkoutError = 'Mohon lengkapi semua field yang diperlukan.';
    } elseif (empty($_SESSION['cart'])) {
        $checkoutError = 'Keranjang belanja Anda kosong.';
    } else {
        // Calculate total and prepare items
        $totalPrice = 0;
        $orderItems = [];
        $stockError = false;
        
        foreach ($_SESSION['cart'] as $productId => $cartItem) {
            $product = getProductById($productId);
            if (!$product) continue;
            
            if ($product['stock'] < $cartItem['quantity']) {
                $checkoutError = "Stok {$product['name']} tidak mencukupi. Tersedia: {$product['stock']}.";
                $stockError = true;
                break;
            }
            
            $subtotal = $product['price'] * $cartItem['quantity'];
            $totalPrice += $subtotal;
            
            $orderItems[] = [
                'product_id' => $productId,
                'quantity' => $cartItem['quantity'],
                'price' => $product['price']
            ];
        }
        
        if (!$stockError && !$checkoutError) {
            $orderData = [
                'user_id' => isLoggedIn() ? $_SESSION['user_id'] : null,
                'total_price' => $totalPrice,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_address' => $customerAddress,
                'notes' => $notes
            ];
            
            $orderId = createOrder($orderData, $orderItems);
            
            if ($orderId) {
                $_SESSION['cart'] = []; // Clear cart
                $checkoutSuccess = true;
                setFlashMessage('success', "Pesanan #$orderId berhasil dibuat! Terima kasih telah berbelanja di ElektroMart.");
                redirect(BASE_URL . '/beli.php?success=' . $orderId);
            } else {
                $checkoutError = 'Gagal memproses pesanan. Silakan coba lagi.';
            }
        }
    }
}

// Get cart items with product details
$cartItems = [];
$cartTotal = 0;

foreach ($_SESSION['cart'] as $productId => $cartItem) {
    $product = getProductById($productId);
    if ($product) {
        $subtotal = $product['price'] * $cartItem['quantity'];
        $cartItems[] = [
            'product' => $product,
            'quantity' => $cartItem['quantity'],
            'subtotal' => $subtotal
        ];
        $cartTotal += $subtotal;
    }
}

$cartCount = count($cartItems);
$orderSuccess = isset($_GET['success']) ? (int)$_GET['success'] : null;

$pageTitle = 'Keranjang Belanja - ElektroMart';
$pageDescription = 'Keranjang belanja Anda di ElektroMart. Review dan checkout produk elektronik pilihan Anda.';

require_once __DIR__ . '/includes/header.php';
?>

<meta name="base-url" content="<?= BASE_URL ?>">

<!-- Breadcrumb -->
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= BASE_URL ?>/index.php">🏠 Beranda</a>
    <span class="separator">›</span>
    <span class="current">🛒 Keranjang Belanja</span>
</nav>

<div class="cart-container">
    <!-- Page Header -->
    <div class="section-header">
        <div>
            <h1 class="section-title">🛒 Keranjang Belanja</h1>
            <p class="section-subtitle"><?= $cartCount ?> produk dalam keranjang</p>
        </div>
        <?php if ($cartCount > 0): ?>
        <a href="<?= BASE_URL ?>/catalog.php" class="btn btn-secondary" id="btnContinueShopping">
            ← Lanjut Belanja
        </a>
        <?php endif; ?>
    </div>
    
    <?php if ($orderSuccess): ?>
    <!-- Order Success -->
    <div class="cart-empty">
        <div class="cart-empty-icon">🎉</div>
        <h2>Pesanan Berhasil!</h2>
        <p>Pesanan #<?= $orderSuccess ?> telah berhasil dibuat. Terima kasih telah berbelanja di ElektroMart!</p>
        <a href="<?= BASE_URL ?>/catalog.php" class="btn btn-primary btn-lg" id="btnShopAgain">🛍️ Belanja Lagi</a>
    </div>
    
    <?php elseif (empty($cartItems)): ?>
    <!-- Empty Cart -->
    <div class="cart-empty">
        <div class="cart-empty-icon">🛒</div>
        <h2>Keranjang Kosong</h2>
        <p>Belum ada produk di keranjang belanja Anda. Yuk mulai belanja!</p>
        <a href="<?= BASE_URL ?>/catalog.php" class="btn btn-primary btn-lg" id="btnStartShopping">📦 Mulai Belanja</a>
    </div>
    
    <?php else: ?>
    <!-- Cart Items -->
    <div class="cart-items" id="cartItemsList">
        <?php foreach ($cartItems as $item): ?>
        <div class="cart-item" data-product-id="<?= $item['product']['id'] ?>" id="cartItem<?= $item['product']['id'] ?>">
            <?php if ($item['product']['image'] && file_exists(UPLOAD_DIR . $item['product']['image'])): ?>
                <img src="<?= UPLOAD_URL . htmlspecialchars($item['product']['image']) ?>" 
                     alt="<?= htmlspecialchars($item['product']['name']) ?>"
                     class="cart-item-image">
            <?php else: ?>
                <div class="cart-item-image no-image" style="display:flex;align-items:center;justify-content:center;font-size:2rem;">📦</div>
            <?php endif; ?>
            
            <div class="cart-item-info">
                <h3><?= htmlspecialchars($item['product']['name']) ?></h3>
                <p><?= $item['product']['category_icon'] ?? '' ?> <?= htmlspecialchars($item['product']['category_name'] ?? '') ?> • Stok: <?= $item['product']['stock'] ?></p>
                <p class="cart-item-subtotal text-accent" style="margin-top:4px; font-weight:600;">
                    <?= formatRupiah($item['subtotal']) ?>
                </p>
            </div>
            
            <div class="cart-item-price"><?= formatRupiah($item['product']['price']) ?>/pcs</div>
            
            <div class="quantity-control">
                <button class="quantity-btn" 
                        data-action="decrease" 
                        data-product-id="<?= $item['product']['id'] ?>"
                        aria-label="Kurangi jumlah">−</button>
                <span class="quantity-value"><?= $item['quantity'] ?></span>
                <button class="quantity-btn" 
                        data-action="increase" 
                        data-product-id="<?= $item['product']['id'] ?>"
                        aria-label="Tambah jumlah">+</button>
            </div>
            
            <button class="cart-item-remove" 
                    data-product-id="<?= $item['product']['id'] ?>"
                    aria-label="Hapus <?= htmlspecialchars($item['product']['name']) ?> dari keranjang">
                🗑️
            </button>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Selected Items Summary (Kategori 7: semua yang dipilih ditampilkan) -->
    <div class="selected-items-summary">
        <h3 style="margin-bottom: var(--space-md); font-size: 1rem;">📋 Ringkasan Produk yang Dipilih</h3>
        <?php foreach ($cartItems as $item): ?>
        <div class="selected-item-row">
            <div>
                <strong><?= htmlspecialchars($item['product']['name']) ?></strong>
                <span class="text-muted text-sm"> × <?= $item['quantity'] ?> pcs</span>
            </div>
            <div class="text-accent" style="font-weight: 600;">
                <?= formatRupiah($item['subtotal']) ?>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="selected-item-row" style="border-top: 2px solid var(--border-color); margin-top: var(--space-sm); padding-top: var(--space-md);">
            <div><strong style="font-size: 1.1rem;">Total Harga</strong></div>
            <div style="font-size: 1.3rem; font-weight: 700; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                <?= formatRupiah($cartTotal) ?>
            </div>
        </div>
    </div>
    
    <!-- Cart Summary -->
    <div class="cart-summary">
        <h2>💳 Ringkasan Belanja</h2>
        <div class="summary-row">
            <span class="summary-label">Subtotal (<?= $cartCount ?> produk)</span>
            <span class="summary-value subtotal-value"><?= formatRupiah($cartTotal) ?></span>
        </div>
        <div class="summary-row">
            <span class="summary-label">Ongkos Kirim</span>
            <span class="summary-value text-success">Gratis</span>
        </div>
        <div class="summary-row total">
            <span class="summary-label">Total Pembayaran</span>
            <span class="summary-value total-value"><?= formatRupiah($cartTotal) ?></span>
        </div>
    </div>
    
    <!-- Checkout Form -->
    <div class="checkout-section">
        <h2>📝 Informasi Pengiriman</h2>
        
        <?php if ($checkoutError): ?>
        <div class="toast-content" style="background: rgba(255,45,149,0.1); border: 1px solid rgba(255,45,149,0.3); border-radius: var(--radius-md); margin-bottom: var(--space-lg);" role="alert">
            <span class="toast-icon">❌</span>
            <span class="toast-message"><?= htmlspecialchars($checkoutError) ?></span>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="checkoutForm" novalidate>
            <input type="hidden" name="checkout" value="1">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="customer_name" class="form-label">
                        Nama Lengkap <span class="required">*</span>
                    </label>
                    <input type="text" id="customer_name" name="customer_name" class="form-input"
                           placeholder="Masukkan nama lengkap"
                           value="<?= htmlspecialchars($customerName ?? (isLoggedIn() ? $_SESSION['full_name'] : '')) ?>"
                           required minlength="3" maxlength="100"
                           aria-required="true">
                    <p class="form-error">Nama minimal 3 karakter</p>
                </div>
                
                <div class="form-group">
                    <label for="customer_phone" class="form-label">
                        Nomor Telepon <span class="required">*</span>
                    </label>
                    <input type="tel" id="customer_phone" name="customer_phone" class="form-input"
                           placeholder="contoh: 08123456789"
                           value="<?= htmlspecialchars($customerPhone ?? '') ?>"
                           required pattern="[0-9]{10,15}"
                           aria-required="true">
                    <p class="form-error">Nomor telepon harus 10-15 digit angka</p>
                </div>
            </div>
            
            <div class="form-group">
                <label for="customer_address" class="form-label">
                    Alamat Pengiriman <span class="required">*</span>
                </label>
                <textarea id="customer_address" name="customer_address" class="form-textarea"
                          placeholder="Masukkan alamat lengkap pengiriman"
                          required minlength="10" maxlength="500"
                          aria-required="true"><?= htmlspecialchars($customerAddress ?? '') ?></textarea>
                <p class="form-error">Alamat minimal 10 karakter</p>
            </div>
            
            <div class="form-group">
                <label for="notes" class="form-label">
                    Catatan (Opsional)
                </label>
                <textarea id="notes" name="notes" class="form-textarea"
                          placeholder="Tambahkan catatan untuk pesanan Anda..."
                          maxlength="500"
                          style="min-height: 60px;"><?= htmlspecialchars($notes ?? '') ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="btnCheckout">
                🛍️ Pesan Sekarang — <?= formatRupiah($cartTotal) ?>
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

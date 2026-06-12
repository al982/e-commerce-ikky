<?php
/**
 * Admin Product Form - ElektroMart
 * Create new product or edit existing product
 * Pre-fills form data when editing (Update functionality)
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Check if editing
$productId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$product = null;
$isEdit = false;

if ($productId) {
    $product = getProductById($productId);
    if (!$product) {
        setFlashMessage('error', 'Produk tidak ditemukan.');
        redirect(BASE_URL . '/admin/products.php');
    }
    $isEdit = true;
}

$pageTitle = ($isEdit ? 'Edit Produk' : 'Tambah Produk Baru') . ' - Admin ElektroMart';
$categories = getCategories();

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan coba lagi.';
    }
    
    // Get form data
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    
    // Validate
    if (empty($name) || strlen($name) < 3) {
        $errors[] = 'Nama produk minimal 3 karakter.';
    }
    if ($price <= 0) {
        $errors[] = 'Harga harus lebih dari 0.';
    }
    if ($stock < 0) {
        $errors[] = 'Stok tidak boleh negatif.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Pilih kategori produk.';
    }
    
    // Handle image upload
    $imageName = $isEdit ? $product['image'] : null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadedImage = uploadProductImage($_FILES['image']);
        if ($uploadedImage) {
            $imageName = $uploadedImage;
        } else {
            $errors[] = 'Gagal upload gambar. Pastikan format (JPG/PNG/GIF/WebP) dan ukuran ≤ 5MB.';
        }
    }
    
    if (empty($errors)) {
        $data = [
            'name' => $name,
            'description' => $description,
            'category_id' => $categoryId,
            'price' => $price,
            'stock' => $stock,
            'image' => $imageName
        ];
        
        if ($isEdit) {
            // Update product
            $success = updateProduct($productId, $data);
            if ($success) {
                setFlashMessage('success', "Produk \"$name\" berhasil diperbarui!");
                redirect(BASE_URL . '/admin/products.php');
            } else {
                $errors[] = 'Gagal memperbarui produk.';
            }
        } else {
            // Create product
            $newId = createProduct($data);
            if ($newId) {
                setFlashMessage('success', "Produk \"$name\" berhasil ditambahkan!");
                redirect(BASE_URL . '/admin/products.php');
            } else {
                $errors[] = 'Gagal menambahkan produk.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="admin-sidebar" role="navigation" aria-label="Menu admin">
        <div class="sidebar-header">
            <h2>⚙️ Panel Admin</h2>
        </div>
        <nav class="sidebar-nav">
            <div class="sidebar-section-title">Menu Utama</div>
            <a href="<?= BASE_URL ?>/admin/index.php" class="sidebar-link">
                <span class="link-icon">📊</span> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/products.php" class="sidebar-link active">
                <span class="link-icon">📦</span> Produk
            </a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="sidebar-link">
                <span class="link-icon">📋</span> Pesanan
            </a>
            <div class="sidebar-section-title">Navigasi</div>
            <a href="<?= BASE_URL ?>/index.php" class="sidebar-link">
                <span class="link-icon">🏠</span> Ke Beranda
            </a>
            <a href="<?= BASE_URL ?>/logout.php" class="sidebar-link">
                <span class="link-icon">🚪</span> Logout
            </a>
        </nav>
    </aside>
    
    <button class="sidebar-toggle" aria-label="Toggle menu">☰</button>
    
    <!-- Main Content -->
    <div class="admin-content">
        <!-- Breadcrumb -->
        <nav class="breadcrumb" aria-label="Breadcrumb" style="padding-left:0;">
            <a href="<?= BASE_URL ?>/admin/index.php">Dashboard</a>
            <span class="separator">›</span>
            <a href="<?= BASE_URL ?>/admin/products.php">Produk</a>
            <span class="separator">›</span>
            <span class="current"><?= $isEdit ? 'Edit' : 'Tambah' ?></span>
        </nav>
        
        <div class="admin-page-header">
            <div>
                <h1><?= $isEdit ? '✏️ Edit Produk' : '➕ Tambah Produk Baru' ?></h1>
                <p><?= $isEdit ? 'Perbarui informasi produk' : 'Isi form di bawah untuk menambahkan produk baru' ?></p>
            </div>
            <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary" id="btnBackToProducts">← Kembali</a>
        </div>
        
        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
        <div class="admin-panel" style="border-color: rgba(255,45,149,0.3); margin-bottom: var(--space-xl);">
            <div style="color: #ff2d55;">
                <strong>⚠️ Terdapat kesalahan:</strong>
                <ul style="margin-top: var(--space-sm); padding-left: var(--space-lg);">
                    <?php foreach ($errors as $err): ?>
                    <li style="list-style: disc; margin-bottom: 4px;"><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Product Form -->
        <div class="admin-panel">
            <form method="POST" action="" enctype="multipart/form-data" class="admin-form" id="productForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="name" class="form-label">
                        Nama Produk <span class="required">*</span>
                    </label>
                    <input type="text" id="name" name="name" class="form-input"
                           placeholder="contoh: Samsung Galaxy S24 Ultra"
                           value="<?= htmlspecialchars($product['name'] ?? $name ?? '') ?>"
                           required minlength="3" maxlength="200"
                           aria-required="true">
                    <p class="form-error">Nama produk minimal 3 karakter</p>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">
                        Deskripsi Produk
                    </label>
                    <textarea id="description" name="description" class="form-textarea"
                              placeholder="Tuliskan deskripsi produk..."
                              maxlength="2000"><?= htmlspecialchars($product['description'] ?? $description ?? '') ?></textarea>
                    <p class="form-hint">Maksimal 2000 karakter</p>
                </div>
                
                <div class="form-group">
                    <label for="category_id" class="form-label">
                        Kategori <span class="required">*</span>
                    </label>
                    <select id="category_id" name="category_id" class="form-select" required aria-required="true">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" 
                                <?= ($product['category_id'] ?? $categoryId ?? '') == $cat['id'] ? 'selected' : '' ?>>
                            <?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price" class="form-label">
                            Harga (Rp) <span class="required">*</span>
                        </label>
                        <input type="number" id="price" name="price" class="form-input"
                               placeholder="contoh: 5000000"
                               value="<?= htmlspecialchars($product['price'] ?? $price ?? '') ?>"
                               required min="1000" max="999999999"
                               step="1000"
                               aria-required="true">
                        <p class="form-hint">Harga dalam Rupiah (minimal Rp 1.000)</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="stock" class="form-label">
                            Stok <span class="required">*</span>
                        </label>
                        <input type="number" id="stock" name="stock" class="form-input"
                               placeholder="contoh: 10"
                               value="<?= htmlspecialchars($product['stock'] ?? $stock ?? '0') ?>"
                               required min="0" max="99999"
                               aria-required="true">
                        <p class="form-hint">Jumlah unit tersedia</p>
                    </div>
                </div>
                
                <!-- Image Upload (Kategori 7: Catalog dan gambar untuk upload) -->
                <div class="form-group">
                    <label class="form-label">
                        Gambar Produk
                    </label>
                    <div class="file-upload" id="fileUploadArea">
                        <input type="file" id="productImage" name="image" 
                               accept="image/jpeg,image/png,image/gif,image/webp"
                               aria-label="Upload gambar produk">
                        <div class="file-upload-icon">📸</div>
                        <p class="file-upload-text">
                            <strong>Klik</strong> atau drag & drop gambar di sini<br>
                            <span class="text-muted">JPG, PNG, GIF, WebP — Maks. 5MB</span>
                        </p>
                    </div>
                    
                    <div id="imagePreview">
                        <?php if ($isEdit && $product['image'] && file_exists(UPLOAD_DIR . $product['image'])): ?>
                        <div class="image-preview" style="margin-top: var(--space-md);">
                            <p class="text-sm text-muted" style="margin-bottom: var(--space-sm);">Gambar saat ini:</p>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($product['image']) ?>" 
                                 alt="Gambar <?= htmlspecialchars($product['name']) ?>">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div style="display: flex; gap: var(--space-md); margin-top: var(--space-xl);">
                    <button type="submit" class="btn btn-primary btn-lg" id="btnSaveProduct">
                        <?= $isEdit ? '💾 Simpan Perubahan' : '➕ Tambah Produk' ?>
                    </button>
                    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary btn-lg" id="btnCancel">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

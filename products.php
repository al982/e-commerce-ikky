<?php
/**
 * Admin Products Page - ElektroMart
 * Product management: list, search, filter with CRUD actions
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$showDeleted = isset($_GET['deleted']);

$pageTitle = 'Kelola Produk - Admin ElektroMart';

// Get products
if ($showDeleted) {
    // Show deleted products for restore
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT p.*, c.name AS category_name, c.icon AS category_icon 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id 
                        WHERE p.is_deleted = 1 
                        ORDER BY p.updated_at DESC");
    $products = $stmt->fetchAll();
    $totalProducts = count($products);
    $totalPages = 1;
} else {
    $filters = ['page' => $page, 'sort' => 'newest'];
    if ($search) $filters['search'] = $search;
    
    $result = getProducts($filters);
    $products = $result['products'];
    $totalPages = $result['total_pages'];
    $totalProducts = $result['total'];
}

$categories = getCategories();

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
        <div class="admin-page-header">
            <div>
                <h1>📦 Kelola Produk</h1>
                <p><?= $totalProducts ?> produk <?= $showDeleted ? '(dihapus)' : 'aktif' ?></p>
            </div>
            <div class="d-flex gap-1 flex-wrap">
                <?php if ($showDeleted): ?>
                    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary">← Produk Aktif</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/admin/products.php?deleted=1" class="btn btn-secondary" id="btnViewDeleted">🗑️ Arsip</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/admin/product_form.php" class="btn btn-primary" id="btnAddProduct">➕ Tambah Produk</a>
            </div>
        </div>
        
        <!-- Search Bar -->
        <?php if (!$showDeleted): ?>
        <form class="filter-bar" method="GET" action="" style="margin-bottom: var(--space-xl);">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" name="search" class="form-input" 
                       placeholder="Cari produk..." 
                       value="<?= htmlspecialchars($search) ?>"
                       id="adminSearch"
                       aria-label="Cari produk">
            </div>
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($search): ?>
                <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary">✕ Reset</a>
            <?php endif; ?>
        </form>
        <?php endif; ?>
        
        <!-- Products Table -->
        <div class="admin-panel">
            <div class="admin-table-wrap">
                <table class="admin-table" aria-label="Daftar produk">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Produk</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Harga</th>
                            <th scope="col">Stok</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted" style="padding: var(--space-2xl);">
                                <?= $showDeleted ? 'Tidak ada produk yang dihapus.' : 'Tidak ada produk ditemukan.' ?>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                            <tr id="productRow<?= $product['id'] ?>">
                                <td class="text-muted">#<?= $product['id'] ?></td>
                                <td>
                                    <div class="table-product-cell">
                                        <?php if ($product['image'] && file_exists(UPLOAD_DIR . $product['image'])): ?>
                                            <img src="<?= UPLOAD_URL . htmlspecialchars($product['image']) ?>" 
                                                 alt="<?= htmlspecialchars($product['name']) ?>">
                                        <?php else: ?>
                                            <div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:var(--bg-secondary);border-radius:var(--radius-sm);font-size:1.5rem;">📦</div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
                                            <div class="product-category"><?= htmlspecialchars(mb_strimwidth($product['description'] ?? '', 0, 50, '...')) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $product['category_icon'] ?? '' ?> <?= htmlspecialchars($product['category_name'] ?? '-') ?></td>
                                <td><strong class="text-accent"><?= formatRupiah($product['price']) ?></strong></td>
                                <td>
                                    <?php if ($product['stock'] > 5): ?>
                                        <span class="stock-badge in-stock"><?= $product['stock'] ?></span>
                                    <?php elseif ($product['stock'] > 0): ?>
                                        <span class="stock-badge low-stock"><?= $product['stock'] ?> ⚠️</span>
                                    <?php else: ?>
                                        <span class="stock-badge out-of-stock">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($showDeleted): ?>
                                            <a href="<?= BASE_URL ?>/admin/product_action.php?action=restore&id=<?= $product['id'] ?>" 
                                               class="btn btn-success btn-sm btn-restore-product"
                                               data-url="<?= BASE_URL ?>/admin/product_action.php?action=restore&id=<?= $product['id'] ?>"
                                               id="btnRestore<?= $product['id'] ?>">
                                                ♻️ Pulihkan
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/admin/product_form.php?id=<?= $product['id'] ?>" 
                                               class="btn btn-secondary btn-sm"
                                               id="btnEdit<?= $product['id'] ?>">
                                                ✏️ Edit
                                            </a>
                                            <a href="<?= BASE_URL ?>/admin/product_action.php?action=delete&id=<?= $product['id'] ?>" 
                                               class="btn btn-danger btn-sm btn-delete-product"
                                               data-product-name="<?= htmlspecialchars($product['name']) ?>"
                                               id="btnDelete<?= $product['id'] ?>">
                                                🗑️ Hapus
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1 && !$showDeleted): ?>
        <nav class="pagination" aria-label="Navigasi halaman">
            <?php
            $queryParams = $_GET;
            unset($queryParams['page']);
            $qs = http_build_query($queryParams);
            $baseUrl = BASE_URL . '/admin/products.php' . ($qs ? '?' . $qs . '&' : '?');
            ?>
            <a href="<?= $baseUrl ?>page=<?= max(1, $page - 1) ?>" class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">‹ Prev</a>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?= $baseUrl ?>page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a href="<?= $baseUrl ?>page=<?= min($totalPages, $page + 1) ?>" class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">Next ›</a>
        </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

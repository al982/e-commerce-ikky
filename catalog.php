<?php
/**
 * Catalog Page - ElektroMart
 * Full product catalog with search, filter, sort, and pagination
 */

require_once __DIR__ . '/includes/functions.php';

// Get filter parameters
$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : null;
$searchQuery = sanitize($_GET['search'] ?? '');
$sortBy = sanitize($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));

// Build filters
$filters = [
    'page' => $page,
    'sort' => $sortBy
];

if ($categoryFilter) {
    $filters['category_id'] = $categoryFilter;
}

if ($searchQuery) {
    $filters['search'] = $searchQuery;
}

// Get products
$result = getProducts($filters);
$products = $result['products'];
$totalPages = $result['total_pages'];
$totalProducts = $result['total'];

// Get categories for filter
$categories = getCategories();

// Get active category name
$activeCategoryName = 'Semua Produk';
if ($categoryFilter) {
    $activeCat = getCategoryById($categoryFilter);
    if ($activeCat) {
        $activeCategoryName = $activeCat['name'];
    }
}

$pageTitle = ($searchQuery ? "Cari: $searchQuery" : $activeCategoryName) . ' - Katalog ElektroMart';
$pageDescription = "Jelajahi koleksi $activeCategoryName di ElektroMart. Temukan produk elektronik berkualitas dengan harga terbaik.";

require_once __DIR__ . '/includes/header.php';
?>

<meta name="base-url" content="<?= BASE_URL ?>">

<!-- Breadcrumb -->
<nav class="breadcrumb" aria-label="Breadcrumb navigasi">
    <a href="<?= BASE_URL ?>/index.php">🏠 Beranda</a>
    <span class="separator">›</span>
    <?php if ($categoryFilter): ?>
        <a href="<?= BASE_URL ?>/catalog.php">Katalog</a>
        <span class="separator">›</span>
        <span class="current"><?= htmlspecialchars($activeCategoryName) ?></span>
    <?php else: ?>
        <span class="current">Katalog</span>
    <?php endif; ?>
</nav>

<section class="section" aria-label="Katalog produk">
    <!-- Page Header -->
    <div class="section-header">
        <div>
            <h1 class="section-title">📦 <?= htmlspecialchars($activeCategoryName) ?></h1>
            <p class="section-subtitle">
                <?php if ($searchQuery): ?>
                    Menampilkan <?= $totalProducts ?> hasil untuk "<strong><?= htmlspecialchars($searchQuery) ?></strong>"
                <?php else: ?>
                    Menampilkan <?= $totalProducts ?> produk
                <?php endif; ?>
            </p>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <form class="filter-bar" method="GET" action="" id="filterForm" role="search" aria-label="Filter dan pencarian produk">
        <?php if ($categoryFilter): ?>
            <input type="hidden" name="category" value="<?= $categoryFilter ?>">
        <?php endif; ?>
        
        <div class="search-box">
            <span class="search-icon">🔍</span>
            <input type="text" 
                   name="search" 
                   class="form-input" 
                   placeholder="Cari produk elektronik..."
                   value="<?= htmlspecialchars($searchQuery) ?>"
                   aria-label="Cari produk"
                   id="searchInput">
        </div>
        
        <select name="sort" class="form-input filter-select" onchange="this.form.submit()" aria-label="Urutkan produk" id="sortSelect">
            <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Terbaru</option>
            <option value="oldest" <?= $sortBy === 'oldest' ? 'selected' : '' ?>>Terlama</option>
            <option value="price_asc" <?= $sortBy === 'price_asc' ? 'selected' : '' ?>>Harga: Rendah ke Tinggi</option>
            <option value="price_desc" <?= $sortBy === 'price_desc' ? 'selected' : '' ?>>Harga: Tinggi ke Rendah</option>
            <option value="name_asc" <?= $sortBy === 'name_asc' ? 'selected' : '' ?>>Nama: A-Z</option>
            <option value="name_desc" <?= $sortBy === 'name_desc' ? 'selected' : '' ?>>Nama: Z-A</option>
        </select>
        
        <button type="submit" class="btn btn-primary" id="btnSearch">Cari</button>
        
        <?php if ($searchQuery || $categoryFilter): ?>
            <a href="<?= BASE_URL ?>/catalog.php" class="btn btn-secondary" id="btnClearFilter">✕ Reset</a>
        <?php endif; ?>
    </form>
    
    <!-- Category Chips -->
    <div class="category-chips" role="navigation" aria-label="Filter kategori">
        <a href="<?= BASE_URL ?>/catalog.php<?= $searchQuery ? '?search=' . urlencode($searchQuery) : '' ?>" 
           class="category-chip <?= !$categoryFilter ? 'active' : '' ?>"
           id="filterAll">
            🏷️ Semua
        </a>
        <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/catalog.php?category=<?= $cat['id'] ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?>" 
           class="category-chip <?= $categoryFilter == $cat['id'] ? 'active' : '' ?>"
           id="filterCat<?= $cat['id'] ?>">
            <?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?>
            <span class="text-muted text-sm">(<?= $cat['product_count'] ?>)</span>
        </a>
        <?php endforeach; ?>
    </div>
    
    <!-- Product Grid -->
    <div class="product-grid" id="productGrid">
        <?php if (empty($products)): ?>
            <div class="cart-empty" style="grid-column: 1/-1;">
                <div class="cart-empty-icon">🔍</div>
                <h2>Produk Tidak Ditemukan</h2>
                <p>Coba gunakan kata kunci lain atau reset filter.</p>
                <a href="<?= BASE_URL ?>/catalog.php" class="btn btn-primary">Lihat Semua Produk</a>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
            <article class="product-card" id="catalogProduct-<?= $product['id'] ?>">
                <div class="product-image-wrap">
                    <?php if ($product['image'] && file_exists(UPLOAD_DIR . $product['image'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($product['image']) ?>" 
                             alt="<?= htmlspecialchars($product['name']) ?>"
                             class="product-image"
                             loading="lazy">
                    <?php else: ?>
                        <div class="no-image">📦</div>
                    <?php endif; ?>
                    
                    <?php if ($product['stock'] <= 0): ?>
                        <span class="product-badge badge-out-of-stock">Stok Habis</span>
                    <?php elseif ($product['stock'] <= 5): ?>
                        <span class="product-badge badge-low-stock">Sisa <?= $product['stock'] ?></span>
                    <?php endif; ?>
                    
                    <?php if ($product['category_name']): ?>
                        <span class="product-category-tag"><?= $product['category_icon'] ?> <?= htmlspecialchars($product['category_name']) ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="product-info">
                    <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                    <p class="product-desc"><?= htmlspecialchars($product['description']) ?></p>
                    <div class="product-footer">
                        <div>
                            <div class="product-price"><?= formatRupiah($product['price']) ?></div>
                            <?php if ($product['stock'] > 0): ?>
                                <span class="product-stock in-stock">Stok: <?= $product['stock'] ?></span>
                            <?php else: ?>
                                <span class="product-stock out-of-stock">Stok Habis</span>
                            <?php endif; ?>
                        </div>
                        <button class="btn-add-cart" 
                                data-product-id="<?= $product['id'] ?>"
                                data-product-name="<?= htmlspecialchars($product['name']) ?>"
                                <?= $product['stock'] <= 0 ? 'disabled' : '' ?>
                                aria-label="Beli <?= htmlspecialchars($product['name']) ?>"
                                id="btnBuy<?= $product['id'] ?>">
                            <?= $product['stock'] <= 0 ? '❌ Habis' : '🛒 Beli' ?>
                        </button>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Navigasi halaman">
        <?php
        // Build query string for pagination links
        $queryParams = $_GET;
        unset($queryParams['page']);
        $queryString = http_build_query($queryParams);
        $basePageUrl = BASE_URL . '/catalog.php' . ($queryString ? '?' . $queryString . '&' : '?');
        ?>
        
        <a href="<?= $basePageUrl ?>page=<?= max(1, $page - 1) ?>" 
           class="page-link <?= $page <= 1 ? 'disabled' : '' ?>"
           aria-label="Halaman sebelumnya"
           id="pagePrev">
            ‹ Prev
        </a>
        
        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
        <a href="<?= $basePageUrl ?>page=<?= $i ?>" 
           class="page-link <?= $i === $page ? 'active' : '' ?>"
           aria-label="Halaman <?= $i ?>"
           id="page<?= $i ?>">
            <?= $i ?>
        </a>
        <?php endfor; ?>
        
        <a href="<?= $basePageUrl ?>page=<?= min($totalPages, $page + 1) ?>" 
           class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>"
           aria-label="Halaman selanjutnya"
           id="pageNext">
            Next ›
        </a>
    </nav>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

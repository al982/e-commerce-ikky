<?php
/**
 * Admin Dashboard - ElektroMart
 * Overview with statistics, recent orders, and quick actions
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Dashboard Admin - ElektroMart';
$stats = getDashboardStats();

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
            <a href="<?= BASE_URL ?>/admin/index.php" class="sidebar-link active" id="sidebarDashboard">
                <span class="link-icon">📊</span> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/products.php" class="sidebar-link" id="sidebarProducts">
                <span class="link-icon">📦</span> Produk
            </a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="sidebar-link" id="sidebarOrders">
                <span class="link-icon">📋</span> Pesanan
            </a>
            
            <div class="sidebar-section-title">Navigasi</div>
            <a href="<?= BASE_URL ?>/index.php" class="sidebar-link" id="sidebarHome">
                <span class="link-icon">🏠</span> Ke Beranda
            </a>
            <a href="<?= BASE_URL ?>/catalog.php" class="sidebar-link" id="sidebarCatalog">
                <span class="link-icon">🛍️</span> Katalog
            </a>
            <a href="<?= BASE_URL ?>/logout.php" class="sidebar-link" id="sidebarLogout">
                <span class="link-icon">🚪</span> Logout
            </a>
        </nav>
    </aside>
    
    <!-- Sidebar Toggle (Mobile) -->
    <button class="sidebar-toggle" aria-label="Toggle menu admin">☰</button>
    
    <!-- Main Content -->
    <div class="admin-content">
        <div class="admin-page-header">
            <div>
                <h1>📊 Dashboard</h1>
                <p>Selamat datang, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/product_form.php" class="btn btn-primary" id="btnAddNewProduct">
                ➕ Tambah Produk
            </a>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card" id="statProducts">
                <div class="stat-icon">📦</div>
                <div class="stat-value"><?= $stats['total_products'] ?></div>
                <div class="stat-label">Total Produk</div>
            </div>
            <div class="stat-card" id="statCategories">
                <div class="stat-icon">📂</div>
                <div class="stat-value"><?= $stats['total_categories'] ?></div>
                <div class="stat-label">Kategori</div>
            </div>
            <div class="stat-card" id="statOrders">
                <div class="stat-icon">📋</div>
                <div class="stat-value"><?= $stats['total_orders'] ?></div>
                <div class="stat-label">Total Pesanan</div>
            </div>
            <div class="stat-card" id="statRevenue">
                <div class="stat-icon">💰</div>
                <div class="stat-value" style="font-size:1.3rem;"><?= formatRupiah($stats['total_revenue']) ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
            <div class="stat-card" id="statLowStock">
                <div class="stat-icon">⚠️</div>
                <div class="stat-value" style="color: #ffaa00;"><?= $stats['low_stock'] ?></div>
                <div class="stat-label">Stok Rendah</div>
            </div>
            <div class="stat-card" id="statOutOfStock">
                <div class="stat-icon">❌</div>
                <div class="stat-value" style="color: #ff2d55;"><?= $stats['out_of_stock'] ?></div>
                <div class="stat-label">Stok Habis</div>
            </div>
            <div class="stat-card" id="statUsers">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?= $stats['total_users'] ?></div>
                <div class="stat-label">Total Pengguna</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <h2 style="font-family: var(--font-heading); margin-bottom: var(--space-lg);">⚡ Aksi Cepat</h2>
        <div class="quick-actions">
            <a href="<?= BASE_URL ?>/admin/product_form.php" class="quick-action-card" id="quickAddProduct">
                <span class="quick-action-icon">➕</span>
                <div class="quick-action-text">
                    Tambah Produk
                    <small>Tambahkan produk baru ke katalog</small>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/admin/products.php" class="quick-action-card" id="quickManageProducts">
                <span class="quick-action-icon">📦</span>
                <div class="quick-action-text">
                    Kelola Produk
                    <small>Edit, hapus, atau restore produk</small>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="quick-action-card" id="quickViewOrders">
                <span class="quick-action-icon">📋</span>
                <div class="quick-action-text">
                    Lihat Pesanan
                    <small>Kelola pesanan masuk</small>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/catalog.php" class="quick-action-card" id="quickViewStore">
                <span class="quick-action-icon">🏪</span>
                <div class="quick-action-text">
                    Lihat Toko
                    <small>Preview tampilan toko</small>
                </div>
            </a>
        </div>
        
        <!-- Recent Orders -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <h2>📋 Pesanan Terbaru</h2>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
            </div>
            
            <?php if (empty($stats['recent_orders'])): ?>
                <p class="text-muted text-center" style="padding: var(--space-xl);">Belum ada pesanan.</p>
            <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table" aria-label="Pesanan terbaru">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['recent_orders'] as $order): ?>
                        <tr>
                            <td>#<?= $order['id'] ?></td>
                            <td><?= htmlspecialchars($order['customer_name'] ?? $order['full_name'] ?? 'Guest') ?></td>
                            <td><strong class="text-accent"><?= formatRupiah($order['total_price']) ?></strong></td>
                            <td>
                                <span class="status-badge status-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td class="text-muted"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Admin Orders Page - ElektroMart
 * View and manage customer orders
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Pesanan - Admin ElektroMart';

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = sanitize($_POST['status']);
    
    if (in_array($newStatus, ['pending', 'completed', 'cancelled'])) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $newStatus, ':id' => $orderId]);
        setFlashMessage('success', "Status pesanan #$orderId diperbarui menjadi $newStatus.");
        redirect(BASE_URL . '/admin/orders.php');
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$orders = getOrders($page);

// Count total orders for pagination
$pdo = getDBConnection();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalPages = ceil($totalOrders / ITEMS_PER_PAGE);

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
            <a href="<?= BASE_URL ?>/admin/products.php" class="sidebar-link">
                <span class="link-icon">📦</span> Produk
            </a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="sidebar-link active">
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
                <h1>📋 Pesanan</h1>
                <p><?= $totalOrders ?> total pesanan</p>
            </div>
        </div>
        
        <div class="admin-panel">
            <div class="admin-table-wrap">
                <table class="admin-table" aria-label="Daftar pesanan">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Telepon</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding: var(--space-2xl);">
                                Belum ada pesanan.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong>#<?= $order['id'] ?></strong></td>
                                <td><?= htmlspecialchars($order['customer_name'] ?? $order['full_name'] ?? 'Guest') ?></td>
                                <td class="text-muted"><?= htmlspecialchars($order['customer_phone'] ?? '-') ?></td>
                                <td><strong class="text-accent"><?= formatRupiah($order['total_price']) ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?= $order['status'] ?>">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
                                <td>
                                    <form method="POST" action="" style="display:inline-flex; gap: 4px; align-items:center;">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <select name="status" class="form-select" 
                                                style="padding:6px 10px; font-size:0.78rem; min-width:auto; width: 130px;"
                                                onchange="this.form.submit()"
                                                aria-label="Update status pesanan #<?= $order['id'] ?>">
                                            <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Navigasi halaman pesanan">
            <a href="<?= BASE_URL ?>/admin/orders.php?page=<?= max(1, $page - 1) ?>" class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">‹ Prev</a>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?= BASE_URL ?>/admin/orders.php?page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a href="<?= BASE_URL ?>/admin/orders.php?page=<?= min($totalPages, $page + 1) ?>" class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">Next ›</a>
        </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Header Include
 * Shared navigation bar and HTML head section
 * Includes: semantic HTML, ARIA labels, responsive meta tags, SEO tags
 */
require_once __DIR__ . '/../config/app.php';

// Get current page for active nav highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Toko elektronik terlengkap dengan harga terbaik. Beli smartphone, laptop, audio, gaming, dan aksesoris elektronik lainnya.';

// Get cart count from session
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta name="keywords" content="toko elektronik, smartphone, laptop, audio, gaming, aksesoris, online shop">
    <meta name="author" content="ElektroMart">
    <meta name="robots" content="index, follow">
    <meta name="theme-color" content="#0a0a0f">
    
    <!-- Open Graph Tags -->
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta property="og:type" content="website">
    
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
    <?php if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <?php endif; ?>
</head>
<body>
    <!-- Skip to main content for accessibility -->
    <a href="#main-content" class="skip-link" aria-label="Langsung ke konten utama">Skip to content</a>
    
    <!-- Top notification bar -->
    <?php $flash = getFlashMessage(); ?>
    <?php if ($flash): ?>
    <div class="toast-notification toast-<?= $flash['type'] ?>" role="alert" aria-live="polite" id="toast-notification">
        <div class="toast-content">
            <span class="toast-icon">
                <?php if ($flash['type'] === 'success'): ?>✅
                <?php elseif ($flash['type'] === 'error'): ?>❌
                <?php elseif ($flash['type'] === 'warning'): ?>⚠️
                <?php else: ?>ℹ️
                <?php endif; ?>
            </span>
            <span class="toast-message"><?= htmlspecialchars($flash['message']) ?></span>
            <button class="toast-close" onclick="this.parentElement.parentElement.remove()" aria-label="Tutup notifikasi">&times;</button>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Navigation Header -->
    <header class="main-header" role="banner">
        <nav class="navbar" role="navigation" aria-label="Navigasi utama">
            <div class="nav-container">
                <!-- Logo -->
                <a href="<?= BASE_URL ?>/index.php" class="nav-logo" aria-label="<?= APP_NAME ?> - Halaman Utama">
                    <span class="logo-icon">⚡</span>
                    <span class="logo-text"><?= APP_NAME ?></span>
                </a>
                
                <!-- Mobile menu toggle -->
                <button class="nav-toggle" id="navToggle" aria-label="Toggle navigasi" aria-expanded="false">
                    <span class="hamburger"></span>
                    <span class="hamburger"></span>
                    <span class="hamburger"></span>
                </button>
                
                <!-- Navigation Links -->
                <div class="nav-menu" id="navMenu">
                    <ul class="nav-links">
                        <li>
                            <a href="<?= BASE_URL ?>/index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>" aria-label="Beranda">
                                <span class="nav-icon">🏠</span> Beranda
                            </a>
                        </li>
                        <li>
                            <a href="<?= BASE_URL ?>/catalog.php" class="nav-link <?= $currentPage === 'catalog' ? 'active' : '' ?>" aria-label="Katalog Produk">
                                <span class="nav-icon">📦</span> Katalog
                            </a>
                        </li>
                        <li>
                            <a href="<?= BASE_URL ?>/beli.php" class="nav-link nav-cart <?= $currentPage === 'beli' ? 'active' : '' ?>" aria-label="Keranjang Belanja">
                                <span class="nav-icon">🛒</span> Beli
                                <?php if ($cartCount > 0): ?>
                                <span class="cart-badge" id="cartBadge"><?= $cartCount ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php if (isAdmin()): ?>
                        <li>
                            <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? 'active' : '' ?>" aria-label="Panel Admin">
                                <span class="nav-icon">⚙️</span> Admin
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    
                    <!-- Auth buttons -->
                    <div class="nav-auth">
                        <?php if (isLoggedIn()): ?>
                            <div class="user-menu">
                                <button class="user-btn" id="userMenuBtn" aria-label="Menu pengguna" aria-expanded="false">
                                    <span class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></span>
                                    <span class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></span>
                                    <span class="user-role-badge role-<?= $_SESSION['user_role'] ?? 'user' ?>"><?= ucfirst($_SESSION['user_role'] ?? 'user') ?></span>
                                </button>
                                <div class="user-dropdown" id="userDropdown">
                                    <div class="dropdown-header">
                                        <strong><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></strong>
                                        <small><?= htmlspecialchars($_SESSION['username']) ?></small>
                                    </div>
                                    <hr>
                                    <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item" id="logoutBtn">
                                        🚪 Logout
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/login.php" class="btn btn-login" aria-label="Masuk ke akun">
                                Login
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main id="main-content" role="main">

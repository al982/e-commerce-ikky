    </main>

    <!-- Footer -->
    <footer class="main-footer" role="contentinfo">
        <div class="footer-container">
            <div class="footer-grid">
                <!-- Brand Column -->
                <div class="footer-col">
                    <a href="<?= BASE_URL ?>/index.php" class="footer-brand" aria-label="ElektroMart">
                        <span class="logo-icon">⚡</span>
                        <span class="logo-text"><?= APP_NAME ?></span>
                    </a>
                    <p class="footer-desc">Toko elektronik terlengkap dengan produk berkualitas dan harga terbaik. Belanja mudah, aman, dan terpercaya.</p>
                </div>
                
                <!-- Quick Links -->
                <div class="footer-col">
                    <h3 class="footer-heading">Menu</h3>
                    <ul class="footer-links" aria-label="Menu footer">
                        <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                        <li><a href="<?= BASE_URL ?>/catalog.php">Katalog</a></li>
                        <li><a href="<?= BASE_URL ?>/beli.php">Keranjang</a></li>
                    </ul>
                </div>
                
                <!-- Categories -->
                <div class="footer-col">
                    <h3 class="footer-heading">Kategori</h3>
                    <ul class="footer-links" aria-label="Kategori produk">
                        <li><a href="<?= BASE_URL ?>/catalog.php?category=1">Smartphone</a></li>
                        <li><a href="<?= BASE_URL ?>/catalog.php?category=2">Laptop</a></li>
                        <li><a href="<?= BASE_URL ?>/catalog.php?category=3">Audio</a></li>
                        <li><a href="<?= BASE_URL ?>/catalog.php?category=4">Gaming</a></li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div class="footer-col">
                    <h3 class="footer-heading">Kontak</h3>
                    <ul class="footer-links footer-contact" aria-label="Informasi kontak">
                        <li>📧 info@elektromart.com</li>
                        <li>📞 +62 812-3456-7890</li>
                        <li>📍 Jl. Teknologi No. 88, Jakarta</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved. Built with ❤️</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <?php if ($currentPage === 'beli' || $currentPage === 'catalog' || $currentPage === 'index'): ?>
    <script src="<?= BASE_URL ?>/assets/js/cart.js"></script>
    <?php endif; ?>
    <?php if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false): ?>
    <script src="<?= BASE_URL ?>/assets/js/admin.js"></script>
    <?php endif; ?>
</body>
</html>

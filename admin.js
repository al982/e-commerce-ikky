/**
 * ElektroMart - Admin Panel JavaScript
 * Handles admin-specific interactions: delete confirmations, sidebar, image preview
 */

document.addEventListener('DOMContentLoaded', () => {
    initAdminSidebar();
    initDeleteConfirmations();
    initImagePreview();
    initAdminSearch();
});

/* ============================================
   ADMIN SIDEBAR (Mobile)
   ============================================ */
function initAdminSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    
    if (!sidebar || !toggleBtn) return;
    
    // Create overlay
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);
    
    toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    });
    
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    });
}

/* ============================================
   DELETE CONFIRMATIONS
   ============================================ */
function initDeleteConfirmations() {
    document.querySelectorAll('.btn-delete-product').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            const productName = this.dataset.productName || 'produk ini';
            const deleteUrl = this.href || this.dataset.url;
            
            const confirmed = await showModal({
                icon: '🗑️',
                title: 'Hapus Produk?',
                message: `Apakah Anda yakin ingin menghapus <strong>${productName}</strong>? Produk ini akan dipindahkan ke arsip dan bisa dipulihkan nanti.`,
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                confirmClass: 'btn-danger'
            });
            
            if (confirmed) {
                showLoading('Menghapus produk...');
                window.location.href = deleteUrl;
            }
        });
    });
    
    // Restore/Undo buttons
    document.querySelectorAll('.btn-restore-product').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            const deleteUrl = this.href || this.dataset.url;
            
            const confirmed = await showModal({
                icon: '♻️',
                title: 'Pulihkan Produk?',
                message: 'Produk ini akan dipulihkan dan ditampilkan kembali di katalog.',
                confirmText: 'Ya, Pulihkan',
                cancelText: 'Batal',
                confirmClass: 'btn-success'
            });
            
            if (confirmed) {
                window.location.href = deleteUrl;
            }
        });
    });
}

/* ============================================
   IMAGE PREVIEW
   ============================================ */
function initImagePreview() {
    const fileInput = document.getElementById('productImage');
    const previewContainer = document.getElementById('imagePreview');
    
    if (!fileInput || !previewContainer) return;
    
    fileInput.addEventListener('change', function() {
        const file = this.files[0];
        previewContainer.innerHTML = '';
        
        if (file) {
            // Validate file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                showToast('Ukuran file terlalu besar. Maksimal 5MB.', 'error');
                this.value = '';
                return;
            }
            
            // Validate file type
            const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                showToast('Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP.', 'error');
                this.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                previewContainer.innerHTML = `
                    <div class="image-preview">
                        <img src="${e.target.result}" alt="Preview gambar produk">
                    </div>
                `;
            };
            reader.readAsDataURL(file);
            
            // Update label
            const label = document.querySelector('.file-upload-text');
            if (label) {
                label.innerHTML = `<strong>${file.name}</strong> (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
            }
        }
    });
}

/* ============================================
   ADMIN SEARCH
   ============================================ */
function initAdminSearch() {
    const searchInput = document.getElementById('adminSearch');
    if (!searchInput) return;
    
    let debounceTimer;
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            const query = this.value.toLowerCase();
            const rows = document.querySelectorAll('.admin-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        }, 300);
    });
}

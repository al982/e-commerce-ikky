/**
 * ElektroMart - Main JavaScript
 * Handles navigation, toast notifications, modals, and general UI interactions
 */

document.addEventListener('DOMContentLoaded', () => {
    initNavigation();
    initToastAutoHide();
    initUserMenu();
    initLazyLoading();
});

/* ============================================
   NAVIGATION
   ============================================ */
function initNavigation() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    
    if (!navToggle || !navMenu) return;
    
    // Create overlay
    const overlay = document.createElement('div');
    overlay.className = 'nav-overlay';
    document.body.appendChild(overlay);
    
    navToggle.addEventListener('click', () => {
        const isOpen = navMenu.classList.toggle('show');
        navToggle.classList.toggle('active');
        overlay.classList.toggle('show');
        navToggle.setAttribute('aria-expanded', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
    });
    
    overlay.addEventListener('click', () => {
        navMenu.classList.remove('show');
        navToggle.classList.remove('active');
        overlay.classList.remove('show');
        navToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    });
    
    // Close on ESC
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navMenu.classList.contains('show')) {
            navMenu.classList.remove('show');
            navToggle.classList.remove('active');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
}

/* ============================================
   TOAST AUTO-HIDE
   ============================================ */
function initToastAutoHide() {
    const toast = document.getElementById('toast-notification');
    if (toast) {
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.4s ease forwards';
            setTimeout(() => toast.remove(), 400);
        }, 4000);
    }
}

// Add slideOut animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOutRight {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(100px); }
    }
`;
document.head.appendChild(style);

/* ============================================
   USER MENU DROPDOWN
   ============================================ */
function initUserMenu() {
    const userBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    
    if (!userBtn || !userDropdown) return;
    
    userBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = userDropdown.classList.toggle('show');
        userBtn.setAttribute('aria-expanded', isOpen);
    });
    
    document.addEventListener('click', () => {
        userDropdown.classList.remove('show');
        userBtn.setAttribute('aria-expanded', 'false');
    });
    
    userDropdown.addEventListener('click', (e) => e.stopPropagation());
}

/* ============================================
   LAZY LOADING IMAGES
   ============================================ */
function initLazyLoading() {
    if ('IntersectionObserver' in window) {
        const lazyImages = document.querySelectorAll('img[loading="lazy"]');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                    }
                    img.classList.add('loaded');
                    observer.unobserve(img);
                }
            });
        }, { rootMargin: '100px' });
        
        lazyImages.forEach(img => observer.observe(img));
    }
}

/* ============================================
   MODAL FUNCTIONS
   ============================================ */
function showModal(options) {
    const existingModal = document.querySelector('.modal-overlay');
    if (existingModal) existingModal.remove();
    
    const modal = document.createElement('div');
    modal.className = 'modal-overlay show';
    modal.innerHTML = `
        <div class="modal-box">
            <div class="modal-icon">${options.icon || '⚠️'}</div>
            <h2 class="modal-title">${options.title || 'Konfirmasi'}</h2>
            <p class="modal-message">${options.message || 'Apakah Anda yakin?'}</p>
            <div class="modal-actions">
                <button class="btn btn-secondary" id="modalCancel">${options.cancelText || 'Batal'}</button>
                <button class="btn ${options.confirmClass || 'btn-danger'}" id="modalConfirm">${options.confirmText || 'Ya, Lanjutkan'}</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    document.body.style.overflow = 'hidden';
    
    return new Promise((resolve) => {
        document.getElementById('modalCancel').addEventListener('click', () => {
            closeModal(modal);
            resolve(false);
        });
        
        document.getElementById('modalConfirm').addEventListener('click', () => {
            closeModal(modal);
            resolve(true);
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal(modal);
                resolve(false);
            }
        });
        
        document.addEventListener('keydown', function handler(e) {
            if (e.key === 'Escape') {
                closeModal(modal);
                resolve(false);
                document.removeEventListener('keydown', handler);
            }
        });
    });
}

function closeModal(modal) {
    modal.classList.remove('show');
    document.body.style.overflow = '';
    setTimeout(() => modal.remove(), 200);
}

/* ============================================
   TOAST NOTIFICATION (Dynamic)
   ============================================ */
function showToast(message, type = 'info') {
    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    
    // Remove existing toast
    const existing = document.querySelector('.toast-notification');
    if (existing) existing.remove();
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="toast-content">
            <span class="toast-icon">${icons[type]}</span>
            <span class="toast-message">${message}</span>
            <button class="toast-close" onclick="this.parentElement.parentElement.remove()" aria-label="Tutup">&times;</button>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.4s ease forwards';
        setTimeout(() => toast.remove(), 400);
    }, 4000);
}

/* ============================================
   LOADING OVERLAY
   ============================================ */
function showLoading(text = 'Memproses...') {
    let overlay = document.querySelector('.loading-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.innerHTML = `<div class="spinner"></div><p class="loading-text">${text}</p>`;
        document.body.appendChild(overlay);
    }
    overlay.classList.add('show');
}

function hideLoading() {
    const overlay = document.querySelector('.loading-overlay');
    if (overlay) {
        overlay.classList.remove('show');
        setTimeout(() => overlay.remove(), 200);
    }
}

/* ============================================
   FORM VALIDATION HELPERS
   ============================================ */
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('invalid');
            isValid = false;
        } else {
            input.classList.remove('invalid');
        }
    });
    
    return isValid;
}

/* ============================================
   NUMBER FORMATTING
   ============================================ */
function formatRupiah(number) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(number);
}

/**
 * ElektroMart - Cart JavaScript
 * Handles add to cart, quantity changes, and cart management via AJAX
 */

document.addEventListener('DOMContentLoaded', () => {
    initAddToCartButtons();
    initQuantityControls();
    initRemoveButtons();
    initCheckoutForm();
});

/* ============================================
   ADD TO CART
   ============================================ */
function initAddToCartButtons() {
    document.querySelectorAll('.btn-add-cart').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            const productName = this.dataset.productName;
            addToCart(productId, 1, this, productName);
        });
    });
}

async function addToCart(productId, quantity, buttonEl, productName) {
    if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.textContent = '⏳';
    }
    
    try {
        const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';
        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        
        const response = await fetch(baseUrl + '/api/cart.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(`${productName || 'Produk'} ditambahkan ke keranjang!`, 'success');
            updateCartBadge(data.cart_count);
            
            // Animate button
            if (buttonEl) {
                buttonEl.textContent = '✓ Added';
                buttonEl.style.background = 'var(--accent-secondary)';
                setTimeout(() => {
                    buttonEl.textContent = '🛒 Beli';
                    buttonEl.style.background = '';
                    buttonEl.disabled = false;
                }, 1500);
            }
        } else {
            showToast(data.message || 'Gagal menambahkan ke keranjang', 'error');
            
            // Redirect if unauthorized
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 2000);
            }

            if (buttonEl) {
                buttonEl.textContent = '🛒 Beli';
                buttonEl.disabled = false;
            }
        }
    } catch (err) {
        console.error('Cart error:', err);
        showToast('Terjadi kesalahan. Silakan coba lagi.', 'error');
        if (buttonEl) {
            buttonEl.textContent = '🛒 Beli';
            buttonEl.disabled = false;
        }
    }
}

/* ============================================
   UPDATE CART BADGE
   ============================================ */
function updateCartBadge(count) {
    let badge = document.getElementById('cartBadge');
    const cartLink = document.querySelector('.nav-cart');
    
    if (count > 0) {
        if (!badge && cartLink) {
            badge = document.createElement('span');
            badge.className = 'cart-badge';
            badge.id = 'cartBadge';
            cartLink.appendChild(badge);
        }
        if (badge) {
            badge.textContent = count;
            badge.style.animation = 'none';
            badge.offsetHeight; // trigger reflow
            badge.style.animation = 'pulse 0.5s ease';
        }
    } else if (badge) {
        badge.remove();
    }
}

/* ============================================
   QUANTITY CONTROLS (Cart Page)
   ============================================ */
function initQuantityControls() {
    document.querySelectorAll('.quantity-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const action = this.dataset.action; // 'increase' or 'decrease'
            const productId = this.dataset.productId;
            const valueEl = this.parentElement.querySelector('.quantity-value');
            let quantity = parseInt(valueEl.textContent);
            
            if (action === 'increase') {
                quantity++;
            } else if (action === 'decrease' && quantity > 1) {
                quantity--;
            } else if (action === 'decrease' && quantity <= 1) {
                // Remove item
                removeFromCart(productId);
                return;
            }
            
            valueEl.textContent = quantity;
            updateCartItem(productId, quantity);
        });
    });
}

async function updateCartItem(productId, quantity) {
    try {
        const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';
        const formData = new FormData();
        formData.append('action', 'update');
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        
        const response = await fetch(baseUrl + '/api/cart.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateCartBadge(data.cart_count);
            updateCartTotals(data.cart_total, data.cart_items);
        }
    } catch (err) {
        console.error('Update cart error:', err);
    }
}

/* ============================================
   REMOVE FROM CART
   ============================================ */
function initRemoveButtons() {
    document.querySelectorAll('.cart-item-remove').forEach(btn => {
        btn.addEventListener('click', async function() {
            const productId = this.dataset.productId;
            const confirmed = await showModal({
                icon: '🗑️',
                title: 'Hapus dari Keranjang?',
                message: 'Produk ini akan dihapus dari keranjang belanja Anda.',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                confirmClass: 'btn-danger'
            });
            
            if (confirmed) {
                removeFromCart(productId);
            }
        });
    });
}

async function removeFromCart(productId) {
    try {
        const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';
        const formData = new FormData();
        formData.append('action', 'remove');
        formData.append('product_id', productId);
        
        const response = await fetch(baseUrl + '/api/cart.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Remove item from DOM with animation
            const cartItem = document.querySelector(`.cart-item[data-product-id="${productId}"]`);
            if (cartItem) {
                cartItem.style.opacity = '0';
                cartItem.style.transform = 'translateX(50px)';
                cartItem.style.transition = 'all 0.3s ease';
                setTimeout(() => {
                    cartItem.remove();
                    
                    // Check if cart is empty
                    const remainingItems = document.querySelectorAll('.cart-item');
                    if (remainingItems.length === 0) {
                        location.reload();
                    }
                }, 300);
            }
            
            updateCartBadge(data.cart_count);
            updateCartTotals(data.cart_total, data.cart_items);
            showToast('Produk dihapus dari keranjang', 'info');
        }
    } catch (err) {
        console.error('Remove cart error:', err);
        showToast('Gagal menghapus produk', 'error');
    }
}

/* ============================================
   UPDATE CART TOTALS
   ============================================ */
function updateCartTotals(total, items) {
    // Update subtotals for each item
    if (items) {
        items.forEach(item => {
            const subtotalEl = document.querySelector(`.cart-item[data-product-id="${item.product_id}"] .cart-item-subtotal`);
            if (subtotalEl) {
                subtotalEl.textContent = formatRupiah(item.subtotal);
            }
        });
    }
    
    // Update total
    const totalEl = document.querySelector('.summary-value.total-value');
    if (totalEl) {
        totalEl.textContent = formatRupiah(total);
    }
    
    const subtotalEl = document.querySelector('.summary-value.subtotal-value');
    if (subtotalEl) {
        subtotalEl.textContent = formatRupiah(total);
    }
}

/* ============================================
   CHECKOUT FORM
   ============================================ */
function initCheckoutForm() {
    const checkoutForm = document.getElementById('checkoutForm');
    if (!checkoutForm) return;
    
    checkoutForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateForm(this)) {
            showToast('Mohon lengkapi semua field yang diperlukan', 'warning');
            return;
        }
        
        const confirmed = await showModal({
            icon: '🛍️',
            title: 'Konfirmasi Pesanan',
            message: 'Apakah Anda yakin ingin melanjutkan pesanan ini?',
            confirmText: 'Ya, Pesan Sekarang',
            cancelText: 'Cek Kembali',
            confirmClass: 'btn-primary'
        });
        
        if (confirmed) {
            showLoading('Memproses pesanan...');
            this.submit();
        }
    });
}

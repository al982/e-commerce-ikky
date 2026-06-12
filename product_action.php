<?php
/**
 * Product Action Handler - ElektroMart
 * Handles delete (soft), restore (undo), and other product actions
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$action = sanitize($_GET['action'] ?? '');
$productId = (int)($_GET['id'] ?? 0);

if ($productId <= 0) {
    setFlashMessage('error', 'ID produk tidak valid.');
    redirect(BASE_URL . '/admin/products.php');
}

switch ($action) {
    case 'delete':
        // Soft delete
        $product = getProductById($productId);
        if ($product) {
            $success = softDeleteProduct($productId);
            if ($success) {
                // Store deleted product ID in session for undo
                $_SESSION['last_deleted_product'] = $productId;
                setFlashMessage('success', "Produk \"{$product['name']}\" berhasil dihapus. Anda dapat memulihkannya dari menu Arsip.");
            } else {
                setFlashMessage('error', 'Gagal menghapus produk.');
            }
        } else {
            setFlashMessage('error', 'Produk tidak ditemukan.');
        }
        redirect(BASE_URL . '/admin/products.php');
        break;
        
    case 'restore':
        // Restore soft-deleted product (undo)
        $success = restoreProduct($productId);
        if ($success) {
            setFlashMessage('success', 'Produk berhasil dipulihkan!');
        } else {
            setFlashMessage('error', 'Gagal memulihkan produk.');
        }
        redirect(BASE_URL . '/admin/products.php?deleted=1');
        break;
        
    default:
        setFlashMessage('error', 'Aksi tidak valid.');
        redirect(BASE_URL . '/admin/products.php');
}

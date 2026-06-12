<?php

require_once __DIR__ . '/../config/app.php';

function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('warning', 'Silakan login terlebih dahulu.');
        redirect(BASE_URL . '/login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlashMessage('error', 'Anda tidak memiliki akses ke halaman ini.');
        redirect(BASE_URL . '/index.php');
    }
}

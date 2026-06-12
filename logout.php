<?php
/**
 * Logout Handler - ElektroMart
 * Destroys user session and redirects to homepage
 */

require_once __DIR__ . '/config/app.php';

// Clear all session data
$_SESSION = [];

// Destroy session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Start new session for flash message
session_start();
setFlashMessage('info', 'Anda telah berhasil logout. Sampai jumpa lagi!');

// Redirect to homepage
header('Location: ' . (isset($_SERVER['HTTP_REFERER']) ? 'index.php' : 'index.php'));
exit;

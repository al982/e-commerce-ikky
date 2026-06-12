<?php
/**
 * Database Configuration
 * Toko Elektronik - Secure PDO Connection
 * 
 * Uses PDO with prepared statements for SQL injection prevention.
 * Connection pooling via persistent connections.
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'toko_elektronik');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true, // Connection pooling
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error but don't expose details in production
            error_log("Database connection failed: " . $e->getMessage());
            die('<div style="text-align:center;padding:50px;font-family:sans-serif;">
                <h2>⚠️ Koneksi Database Gagal</h2>
                <p>Pastikan MySQL sudah berjalan dan database <code>toko_elektronik</code> sudah dibuat.</p>
                <p>Jalankan file <code>sql/database.sql</code> di phpMyAdmin untuk membuat database.</p>
            </div>');
        }
    }
    
    return $pdo;
}

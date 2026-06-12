<?php
/**
 * Login Page - ElektroMart
 * User authentication with form validation
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL . '/index.php');
}

// Handle login form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi.';
    } else {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT id, username, email, password, full_name, role FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Login successful - set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                
                setFlashMessage('success', 'Selamat datang kembali, ' . $user['full_name'] . '!');
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    redirect(BASE_URL . '/admin/index.php');
                } else {
                    redirect(BASE_URL . '/index.php');
                }
            } else {
                $error = 'Username atau password salah.';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Login - ElektroMart';
$pageDescription = 'Masuk ke akun ElektroMart Anda untuk belanja elektronik online.';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Login Container -->
<section class="auth-container" aria-label="Halaman login">
    <div class="auth-card">
        <div class="auth-header">
            <span class="logo-icon">⚡</span>
            <h1>Selamat Datang</h1>
            <p>Masuk ke akun <?= APP_NAME ?> Anda</p>
        </div>
        
        <?php if ($error): ?>
        <div class="toast-content" style="background: rgba(255,45,149,0.1); border: 1px solid rgba(255,45,149,0.3); border-radius: var(--radius-md); margin-bottom: var(--space-lg);" role="alert">
            <span class="toast-icon">❌</span>
            <span class="toast-message"><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="loginForm" novalidate>
            <div class="form-group">
                <label for="username" class="form-label">
                    Username <span class="required">*</span>
                </label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-input" 
                       placeholder="Masukkan username"
                       value="<?= htmlspecialchars($username ?? '') ?>"
                       required 
                       minlength="3"
                       autocomplete="username"
                       aria-label="Username"
                       aria-required="true">
                <p class="form-error">Username minimal 3 karakter</p>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">
                    Password <span class="required">*</span>
                </label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-input" 
                       placeholder="Masukkan password"
                       required 
                       minlength="4"
                       autocomplete="current-password"
                       aria-label="Password"
                       aria-required="true">
                <p class="form-error">Password minimal 4 karakter</p>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="btnLogin">
                🔐 Masuk
            </button>
        </form>
        
        <div class="demo-credentials">
            <h4>🔑 Demo Login</h4>
            <p>
                <strong>Admin:</strong> <code>admin</code> / <code>admin123</code><br>
                <strong>User:</strong> <code>user</code> / <code>user123</code>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

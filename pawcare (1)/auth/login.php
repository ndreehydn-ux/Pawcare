<?php
// Determine root path regardless of where this file lives
$rootPath = dirname(__DIR__); // goes up from auth/ to pawcare/
require_once $rootPath . '/config/config.php';
require_once $rootPath . '/config/middleware.php';

redirectIfCustomerLoggedIn();

$error   = '';
$success = getFlash('success') ?? '';

if (isPost()) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Request tidak valid. Silakan coba lagi.';
    } elseif (!checkRateLimit('login', 5, 300)) {
        $error = 'Terlalu banyak percobaan login. Silakan tunggu beberapa menit.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        $result = attemptCustomerLogin($email, $password);

        if ($result['success']) {
            loginCustomer($result['user']);
            if ($remember) {
                setcookie('pawcare_remember', base64_encode($result['user']['email']), time() + (86400 * 30), '/', '', false, true);
            }
            $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/customer/home.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$rememberedEmail = '';
if (isset($_COOKIE['pawcare_remember'])) {
    $rememberedEmail = base64_decode($_COOKIE['pawcare_remember']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In – PawCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FIX: semua path pakai APP_URL agar selalu absolute -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">

    <!-- Left Panel: Image -->
    <div class="auth-panel-image">
        <img src="https://images.unsplash.com/photo-1601758124510-52d02ddb7cbd?w=900&q=80" alt="Dog" class="auth-bg-img">
        <div class="auth-image-overlay"></div>
        <div class="auth-image-content">
            <div class="auth-logo">
                <span class="auth-logo-icon">🐾</span>
                <span class="auth-logo-text">PawCare</span>
            </div>
            <h2 class="auth-image-headline">The Best Care for Your<br>Furry Friends</h2>
            <p class="auth-image-sub">Professional grooming, walking, and wellness services delivered right to your doorstep.</p>
            <div class="auth-trust-badges">
                <span class="auth-badge"><span>🛡️</span> Trusted Professionals</span>
                <span class="auth-badge"><span>❤️</span> Health First</span>
            </div>
        </div>
    </div>

    <!-- Right Panel: Form -->
    <div class="auth-panel-form">
        <div class="auth-form-inner">

            <div class="auth-form-header">
                <h1 class="auth-form-title">Welcome Back</h1>
                <p class="auth-form-subtitle">Sign in to continue caring for your best friend.</p>
            </div>

            <?php if ($error): ?>
                <div class="auth-alert auth-alert-error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="auth-alert auth-alert-success">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="" novalidate>
                <?= csrfField() ?>

                <div class="auth-field">
                    <label class="auth-label" for="email">Email Address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="auth-input"
                            placeholder="name@example.com"
                            value="<?= htmlspecialchars($rememberedEmail ?: ($_POST['email'] ?? '')) ?>"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <div class="auth-field">
                    <div class="auth-label-row">
                        <label class="auth-label" for="password">Password</label>
                        <a href="<?= APP_URL ?>/auth/forgotpassword.php" class="auth-forgot-link">Forgot Password?</a>
                    </div>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="auth-input"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="auth-toggle-pw" onclick="togglePassword('password', this)" aria-label="Toggle password">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="auth-remember-row">
                    <label class="auth-checkbox-label">
                        <input type="checkbox" name="remember" class="auth-checkbox" <?= $rememberedEmail ? 'checked' : '' ?>>
                        <span class="auth-checkbox-custom"></span>
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit" class="auth-btn-primary">Sign In</button>

                <div class="auth-divider"><span>OR CONTINUE WITH</span></div>

                <div class="auth-social-row">
                    <button type="button" class="auth-social-btn" title="Google">
                        <svg width="20" height="20" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                    </button>
                    <button type="button" class="auth-social-btn" title="X / Twitter">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.744l7.73-8.835L1.254 2.25H8.08l4.253 5.622zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                        </svg>
                    </button>
                    <button type="button" class="auth-social-btn" title="Facebook">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="#1877F2">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </button>
                </div>

                <p class="auth-switch-text">
                    Don't have an account? <a href="<?= APP_URL ?>/auth/signup.php" class="auth-switch-link">Sign Up</a>
                </p>
                <p class="auth-admin-link-text">
                    Admin? <a href="<?= APP_URL ?>/admin/login.php" class="auth-switch-link">Admin Login</a>
                </p>
            </form>

        </div>
    </div>

</div>

<script src="<?= APP_URL ?>/assets/js/auth.js"></script>
</body>
</html>
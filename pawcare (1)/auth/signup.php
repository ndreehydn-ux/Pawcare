<?php
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/config.php';
require_once $rootPath . '/config/middleware.php';

redirectIfCustomerLoggedIn();

$error   = '';
$success = '';
$formData = [];

if (isPost()) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Request tidak valid. Silakan coba lagi.';
    } elseif (!checkRateLimit('register', 3, 600)) {
        $error = 'Terlalu banyak percobaan registrasi. Silakan tunggu beberapa menit.';
    } else {
        $name     = $_POST['name'] ?? '';
        $email    = $_POST['email'] ?? '';
        $phone    = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        $formData = compact('name', 'email', 'phone');

        if ($password !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $result = registerCustomer($name, $email, $password, $phone);

            if ($result['success']) {
                loginCustomer($result['user']);
                setFlash('success', 'Selamat datang di PawCare, ' . $result['user']['name'] . '! 🐾');
                header('Location: ' . APP_URL . '/customer/home.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up – PawCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">

    <!-- Left Panel -->
    <div class="auth-panel-image">
        <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=900&q=80" alt="Dog" class="auth-bg-img">
        <div class="auth-image-overlay"></div>
        <div class="auth-image-content">
            <div class="auth-logo">
                <span class="auth-logo-icon">🐾</span>
                <span class="auth-logo-text">PawCare</span>
            </div>
            <h2 class="auth-image-headline">Join the PawCare<br>Family Today</h2>
            <p class="auth-image-sub">Access premium pet services with one simple account. Your furry friend deserves the best.</p>
            <div class="auth-feature-list">
                <div class="auth-feature-item"><span>✂️</span> Professional Grooming</div>
                <div class="auth-feature-item"><span>🦮</span> Safe Pet Walking</div>
                <div class="auth-feature-item"><span>🏨</span> Luxury Pet Hotel</div>
                <div class="auth-feature-item"><span>🚗</span> Reliable Pet Taxi</div>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="auth-panel-form">
        <div class="auth-form-inner">

            <div class="auth-form-header">
                <h1 class="auth-form-title">Create Account</h1>
                <p class="auth-form-subtitle">Start your pet care journey with PawCare.</p>
            </div>

            <?php if ($error): ?>
                <div class="auth-alert auth-alert-error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="" novalidate id="signupForm">
                <?= csrfField() ?>

                <div class="auth-field">
                    <label class="auth-label" for="name">Full Name</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <input type="text" id="name" name="name" class="auth-input" placeholder="Your full name"
                            value="<?= htmlspecialchars($formData['name'] ?? '') ?>" required autocomplete="name">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="email">Email Address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </span>
                        <input type="email" id="email" name="email" class="auth-input" placeholder="name@example.com"
                            value="<?= htmlspecialchars($formData['email'] ?? '') ?>" required autocomplete="email">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="phone">Phone Number</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 9.91a16 16 0 0 0 6.07 6.07l.92-.92a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                        </span>
                        <input type="tel" id="phone" name="phone" class="auth-input" placeholder="08xxxxxxxxxx"
                            value="<?= htmlspecialchars($formData['phone'] ?? '') ?>" required autocomplete="tel">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">Password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input type="password" id="password" name="password" class="auth-input"
                            placeholder="Min. 6 characters" required autocomplete="new-password">
                        <button type="button" class="auth-toggle-pw" onclick="togglePassword('password', this)" aria-label="Toggle password">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <div class="auth-pw-strength" id="pwStrength" style="display:none">
                        <div class="auth-pw-bar"><div class="auth-pw-fill" id="pwFill"></div></div>
                        <span class="auth-pw-label" id="pwLabel"></span>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="confirm_password">Confirm Password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input type="password" id="confirm_password" name="confirm_password" class="auth-input"
                            placeholder="Repeat your password" required autocomplete="new-password">
                        <button type="button" class="auth-toggle-pw" onclick="togglePassword('confirm_password', this)" aria-label="Toggle confirm password">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <span class="auth-match-hint" id="matchHint"></span>
                </div>

                <div class="auth-tos-row">
                    <label class="auth-checkbox-label">
                        <input type="checkbox" name="agree_tos" class="auth-checkbox" required id="agreeTos">
                        <span class="auth-checkbox-custom"></span>
                        <span>I agree to the
                            <a href="<?= APP_URL ?>/auth/terms.php?from=signup" class="auth-switch-link">Terms &amp; Conditions</a>
                            dan
                            <a href="<?= APP_URL ?>/auth/terms.php?from=signup" class="auth-switch-link">Privacy Policy</a>
                        </span>
                    </label>
                </div>

                <button type="submit" class="auth-btn-primary" id="submitBtn" disabled>
                    Create Account
                </button>

                <p class="auth-switch-text">
                    Already have an account? <a href="<?= APP_URL ?>/auth/login.php" class="auth-switch-link">Sign In</a>
                </p>
            </form>
        </div>
    </div>
</div>

<script src="<?= APP_URL ?>/assets/js/auth.js"></script>
<script>
// Password strength meter
document.getElementById('password').addEventListener('input', function () {
    const val = this.value;
    const wrap = document.getElementById('pwStrength');
    const fill = document.getElementById('pwFill');
    const label = document.getElementById('pwLabel');
    if (!val) { wrap.style.display = 'none'; return; }
    wrap.style.display = 'flex';

    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct: '20%', color: '#ef4444', text: 'Very Weak' },
        { pct: '40%', color: '#f97316', text: 'Weak' },
        { pct: '60%', color: '#eab308', text: 'Fair' },
        { pct: '80%', color: '#22c55e', text: 'Strong' },
        { pct: '100%', color: '#16a34a', text: 'Very Strong' },
    ];
    const lvl = levels[Math.min(score - 1, 4)] || levels[0];
    fill.style.width = lvl.pct;
    fill.style.backgroundColor = lvl.color;
    label.textContent = lvl.text;
    label.style.color = lvl.color;
});

// Password match
document.getElementById('confirm_password').addEventListener('input', function () {
    const pw = document.getElementById('password').value;
    const hint = document.getElementById('matchHint');
    if (!this.value) { hint.textContent = ''; return; }
    if (this.value === pw) {
        hint.textContent = '✓ Passwords match';
        hint.style.color = '#22c55e';
    } else {
        hint.textContent = '✗ Passwords do not match';
        hint.style.color = '#ef4444';
    }
});

// Disable submit until TOS checked
document.getElementById('agreeTos').addEventListener('change', function () {
    document.getElementById('submitBtn').disabled = !this.checked;
});

// Auto-centang checkbox jika user baru kembali dari halaman T&C dan setuju
(function () {
    var urlParams = new URLSearchParams(window.location.search);
    var agreed = urlParams.get('tnc') === 'agreed' ||
                 sessionStorage.getItem('pawcare_tnc_agreed') === '1';
    if (agreed) {
        var cb  = document.getElementById('agreeTos');
        var btn = document.getElementById('submitBtn');
        if (cb)  cb.checked = true;
        if (btn) btn.disabled = false;
        sessionStorage.removeItem('pawcare_tnc_agreed');
        // Bersihkan query string dari URL tanpa reload
        if (window.history.replaceState) {
            var cleanUrl = window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
        }
    }
})();
</script>
</body>
</html>
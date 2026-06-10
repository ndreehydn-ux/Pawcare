<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';

redirectIfCustomerLoggedIn();

$step    = $_GET['step'] ?? 'email';   // email | verify | reset | done
$error   = '';
$success = '';

// ── STEP: email → send OTP simulation ──────────────────────
if (isPost() && $step === 'email') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Request tidak valid.';
    } elseif (!checkRateLimit('forgot_pw', 3, 600)) {
        $error = 'Terlalu banyak percobaan. Silakan tunggu beberapa menit.';
    } else {
        $email = sanitizeEmail($_POST['email'] ?? '');
        if (!$email) {
            $error = 'Format email tidak valid.';
        } else {
            global $DUMMY_CUSTOMERS;
            $found = false;
            foreach ($DUMMY_CUSTOMERS as $u) {
                if (strtolower($u['email']) === strtolower($email)) { $found = true; break; }
            }
            // Always say "sent" to prevent email enumeration
            $_SESSION['fp_email'] = $email;
            $_SESSION['fp_otp']   = '123456'; // dummy OTP (always 123456 for demo)
            $_SESSION['fp_otp_ts']= time();
            header('Location: ' . APP_URL . '/auth/forgotpassword.php?step=verify');
            exit;
        }
    }
}

// ── STEP: verify OTP ──────────────────────────────────────
if (isPost() && $step === 'verify') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Request tidak valid.';
    } else {
        $otp = trim($_POST['otp'] ?? '');
        if (empty($_SESSION['fp_otp']) || empty($_SESSION['fp_email'])) {
            header('Location: ' . APP_URL . '/auth/forgotpassword.php'); exit;
        }
        if (time() - ($_SESSION['fp_otp_ts'] ?? 0) > 300) {
            $error = 'Kode OTP sudah kadaluarsa. Silakan kirim ulang.';
        } elseif ($otp !== $_SESSION['fp_otp']) {
            $error = 'Kode OTP tidak valid.';
        } else {
            $_SESSION['fp_verified'] = true;
            header('Location: ' . APP_URL . '/auth/forgotpassword.php?step=reset'); exit;
        }
    }
}

// ── STEP: reset password ──────────────────────────────────
if (isPost() && $step === 'reset') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Request tidak valid.';
    } elseif (empty($_SESSION['fp_verified']) || empty($_SESSION['fp_email'])) {
        header('Location: ' . APP_URL . '/auth/forgotpassword.php'); exit;
    } else {
        $pw  = $_POST['password'] ?? '';
        $pw2 = $_POST['confirm_password'] ?? '';
        if (strlen($pw) < 6) {
            $error = 'Password minimal 6 karakter.';
        } elseif ($pw !== $pw2) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            // In real app: update DB. Here we just clear session and redirect.
            unset($_SESSION['fp_email'], $_SESSION['fp_otp'], $_SESSION['fp_otp_ts'], $_SESSION['fp_verified']);
            setFlash('success', 'Password berhasil diubah! Silakan login dengan password baru Anda.');
            header('Location: ' . APP_URL . '/auth/forgotpassword.php?step=done'); exit;
        }
    }
}

// Guard steps
if ($step === 'verify' && empty($_SESSION['fp_email'])) {
    header('Location: ' . APP_URL . '/auth/forgotpassword.php'); exit;
}
if ($step === 'reset' && empty($_SESSION['fp_verified'])) {
    header('Location: ' . APP_URL . '/auth/forgotpassword.php'); exit;
}

$fpEmail = $_SESSION['fp_email'] ?? '';
$maskedEmail = '';
if ($fpEmail) {
    [$local, $domain] = explode('@', $fpEmail);
    $maskedEmail = substr($local, 0, 2) . str_repeat('*', max(strlen($local) - 2, 3)) . '@' . $domain;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password – PawCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
</head>
<body class="auth-body">

<div class="auth-wrapper auth-wrapper-centered">

    <div class="auth-card">

        <!-- Back link -->
        <?php if ($step !== 'done'): ?>
        <a href="<?= $step === 'email' ? APP_URL . '/auth/login.php' : APP_URL . '/auth/forgotpassword.php' ?>" class="auth-back-link">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            <?= $step === 'email' ? 'Back to Login' : 'Back' ?>
        </a>
        <?php endif; ?>

        <!-- Logo -->
        <div class="auth-card-logo">
            <span class="auth-logo-icon">🐾</span>
            <span class="auth-logo-text">PawCare</span>
        </div>

        <?php if ($error): ?>
            <div class="auth-alert auth-alert-error">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- ═══ STEP: email ═══ -->
        <?php if ($step === 'email'): ?>
            <div class="auth-card-icon-wrap">
                <div class="auth-card-icon">🔒</div>
            </div>
            <h1 class="auth-card-title">Forgot Password?</h1>
            <p class="auth-card-desc">Enter your registered email address. We'll send you a verification code to reset your password.</p>

            <form method="POST" action="?step=email" class="auth-form" novalidate>
                <?= csrfField() ?>
                <div class="auth-field">
                    <label class="auth-label" for="email">Email Address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </span>
                        <input type="email" id="email" name="email" class="auth-input" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
                    </div>
                </div>
                <button type="submit" class="auth-btn-primary">Send Reset Code</button>
            </form>

        <!-- ═══ STEP: verify ═══ -->
        <?php elseif ($step === 'verify'): ?>
            <div class="auth-card-icon-wrap">
                <div class="auth-card-icon">📧</div>
            </div>
            <h1 class="auth-card-title">Check Your Email</h1>
            <p class="auth-card-desc">We've sent a 6-digit verification code to<br><strong><?= htmlspecialchars($maskedEmail) ?></strong></p>
            <p class="auth-card-desc auth-card-desc-hint">Demo: use code <strong>123456</strong></p>

            <form method="POST" action="?step=verify" class="auth-form" novalidate>
                <?= csrfField() ?>
                <div class="auth-field">
                    <label class="auth-label">Verification Code</label>
                    <div class="auth-otp-row" id="otpRow">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="text" class="auth-otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="one-time-code">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="otp" id="otpHidden">
                </div>
                <button type="submit" class="auth-btn-primary" id="verifyBtn" disabled>Verify Code</button>
                <div class="auth-resend-row">
                    <span class="auth-resend-text">Didn't receive the code?</span>
                    <button type="button" class="auth-resend-btn" id="resendBtn" disabled>
                        Resend in <span id="resendTimer">60</span>s
                    </button>
                </div>
            </form>

        <!-- ═══ STEP: reset ═══ -->
        <?php elseif ($step === 'reset'): ?>
            <div class="auth-card-icon-wrap">
                <div class="auth-card-icon">🔑</div>
            </div>
            <h1 class="auth-card-title">Set New Password</h1>
            <p class="auth-card-desc">Create a strong new password for your PawCare account.</p>

            <form method="POST" action="?step=reset" class="auth-form" novalidate>
                <?= csrfField() ?>
                <div class="auth-field">
                    <label class="auth-label" for="password">New Password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input type="password" id="password" name="password" class="auth-input" placeholder="Min. 6 characters" required autofocus>
                        <button type="button" class="auth-toggle-pw" onclick="togglePassword('password', this)">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="auth-field">
                    <label class="auth-label" for="confirm_password">Confirm New Password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input type="password" id="confirm_password" name="confirm_password" class="auth-input" placeholder="Repeat new password" required>
                        <button type="button" class="auth-toggle-pw" onclick="togglePassword('confirm_password', this)">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <span class="auth-match-hint" id="matchHint"></span>
                </div>
                <button type="submit" class="auth-btn-primary">Reset Password</button>
            </form>

        <!-- ═══ STEP: done ═══ -->
        <?php elseif ($step === 'done'): ?>
            <div class="auth-success-wrap">
                <div class="auth-success-icon">✅</div>
                <h1 class="auth-card-title">Password Reset!</h1>
                <p class="auth-card-desc">Your password has been successfully updated. You can now sign in with your new password.</p>
                <a href="<?= APP_URL ?>/auth/login.php" class="auth-btn-primary auth-btn-block">Back to Sign In</a>
            </div>
        <?php endif; ?>

    </div>

</div>

<script src="<?= APP_URL ?>/assets/js/auth.js"></script>
<script>
<?php if ($step === 'verify'): ?>
// OTP input handling
(function () {
    const inputs = document.querySelectorAll('.auth-otp-input');
    const hidden = document.getElementById('otpHidden');
    const btn    = document.getElementById('verifyBtn');

    inputs.forEach((inp, i) => {
        inp.addEventListener('input', () => {
            inp.value = inp.value.replace(/[^0-9]/g, '').slice(-1);
            if (inp.value && i < inputs.length - 1) inputs[i + 1].focus();
            syncOtp();
        });
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !inp.value && i > 0) inputs[i - 1].focus();
        });
        inp.addEventListener('paste', (e) => {
            e.preventDefault();
            const pasted = e.clipboardData.getData('text').replace(/[^0-9]/g, '');
            inputs.forEach((el, idx) => { el.value = pasted[idx] || ''; });
            syncOtp();
            inputs[Math.min(pasted.length, inputs.length - 1)].focus();
        });
    });

    function syncOtp() {
        const val = Array.from(inputs).map(i => i.value).join('');
        hidden.value = val;
        btn.disabled = val.length !== 6;
    }

    // Countdown resend
    let sec = 60;
    const timerEl = document.getElementById('resendTimer');
    const resendBtn = document.getElementById('resendBtn');
    const iv = setInterval(() => {
        sec--;
        timerEl.textContent = sec;
        if (sec <= 0) {
            clearInterval(iv);
            resendBtn.disabled = false;
            resendBtn.textContent = 'Resend Code';
        }
    }, 1000);

    resendBtn.addEventListener('click', () => {
        window.location.href = '<?= APP_URL ?>/auth/forgotpassword.php';
    });
})();
<?php endif; ?>

<?php if ($step === 'reset'): ?>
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
<?php endif; ?>
</script>
</body>
</html>
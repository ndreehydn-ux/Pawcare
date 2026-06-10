<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
redirectIfAdminLoggedIn();

$error = '';
if (isPost()) {
    if (!checkRateLimit('admin_login', 5, 300)) {
        $error = 'Terlalu banyak percobaan. Tunggu 5 menit.';
    } else {
        $email    = postParam('email');
        $password = $_POST['password'] ?? '';
        $result   = attemptAdminLogin($email, $password);
        if ($result['success']) {
            loginAdmin($result['admin']);
            $dest = $_SESSION['admin_redirect'] ?? APP_URL.'/admin/dashboard.php';
            unset($_SESSION['admin_redirect']);
            header('Location: '.$dest); exit;
        }
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — PawCare</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">

  <!-- Left image panel -->
  <div class="auth-panel-image">
    <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=900&q=80"
         alt="Dog" class="auth-bg-img">
    <div class="auth-image-overlay"></div>
    <div class="auth-image-content">
      <div class="auth-logo">
        <div class="auth-logo-icon">🐾</div>
        <span class="auth-logo-text">PawCare</span>
      </div>
      <div class="auth-feature-list">
        <div class="auth-feature-item">📊 Real-time booking dashboard</div>
        <div class="auth-feature-item">👥 Staff & groomer management</div>
        <div class="auth-feature-item">💰 Revenue analytics & reports</div>
        <div class="auth-feature-item">🏨 Hotel room management</div>
      </div>
      <h2 class="auth-image-headline">Manage Your<br>Pet Care Business</h2>
      <p class="auth-image-sub">Complete admin panel for all PawCare operations.</p>
      <div class="auth-trust-badges">
        <span class="auth-badge">🔒 Secure Login</span>
        <span class="auth-badge">⚡ Live Data</span>
      </div>
    </div>
  </div>

  <!-- Right form panel -->
  <div class="auth-panel-form">
    <div class="auth-form-inner animate-fade-in-up">

      <div style="display:flex;align-items:center;gap:8px;margin-bottom:28px">
        <div style="width:36px;height:36px;background:#E8742A;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px">🐾</div>
        <span style="font-size:16px;font-weight:800;color:#E8742A">PawCare Admin</span>
      </div>

      <div class="auth-form-header">
        <h1 class="auth-form-title">Admin Login</h1>
        <p class="auth-form-subtitle">Welcome Back — Sign in to manage your pet care platform.</p>
      </div>

      <?php if ($error): ?>
      <div class="auth-alert auth-alert-error">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <form class="auth-form" method="POST" action="">
        <?= csrfField() ?>

        <!-- Email -->
        <div class="auth-field">
          <label class="auth-label">Email Address</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </span>
            <input type="email" name="email" class="auth-input"
                   placeholder="name@example.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   required autocomplete="email">
          </div>
        </div>

        <!-- Password -->
        <div class="auth-field">
          <div class="auth-label-row">
            <label class="auth-label">Password</label>
            <a href="<?= APP_URL ?>/auth/forgotpassword.php" class="auth-forgot-link">Forgot Password?</a>
          </div>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <input type="password" name="password" id="pwField" class="auth-input"
                   placeholder="••••••••" required autocomplete="current-password">
            <button type="button" class="auth-toggle-pw" onclick="togglePw('pwField',this)" aria-label="Show password">
              <svg id="eyeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="auth-btn-primary">Log In</button>
      </form>

      <p class="auth-admin-link-text" style="margin-top:12px">
        <a href="<?= APP_URL ?>/auth/login.php" class="auth-switch-link">← Customer Login</a>
      </p>

      
    </div>
  </div>
</div>

<script>
function togglePw(id, btn) {
  var f = document.getElementById(id);
  var show = f.type === 'password';
  f.type = show ? 'text' : 'password';
  btn.querySelector('svg').style.stroke = show ? '#E8742A' : '';
}
</script>
</body>
</html>
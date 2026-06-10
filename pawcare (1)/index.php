<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/middleware.php';

if (isAdminLoggedIn()) {
    header('Location: ' . APP_URL . '/admin/dashboard.php'); exit;
}
if (isCustomerLoggedIn()) {
    header('Location: ' . APP_URL . '/customer/home.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PawCare — The Best Care for Your Furry Friends</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <style>
    /* ── Reset for full-screen splash ── */
    html, body { margin:0; padding:0; height:100%; overflow:hidden; }

    /* ── Splash wrapper ── */
    .splash-page {
      position: relative;
      width: 100vw; height: 100vh;
      display: flex; flex-direction: column;
      overflow: hidden;
    }

    /* ── Background image ── */
    .splash-bg {
      position: absolute; inset: 0;
      background-image: url('https://images.unsplash.com/photo-1552053831-71594a27632d?w=1400&q=90');
      background-size: cover;
      background-position: center 20%;
      z-index: 0;
      transform: scale(1.05);
      transition: transform 10s ease;
    }
    .splash-page.loaded .splash-bg { transform: scale(1); }

    /* ── Multi-layer overlay for depth ── */
    .splash-overlay {
      position: absolute; inset: 0; z-index: 1;
      background:
        linear-gradient(to bottom,
          rgba(0,0,0,0.05) 0%,
          rgba(0,0,0,0.15) 35%,
          rgba(15,8,0,0.78) 80%,
          rgba(15,8,0,0.92) 100%
        );
    }

    /* ── Top bar ── */
    .splash-topbar {
      position: relative; z-index: 3;
      display: flex; align-items: center; justify-content: space-between;
      padding: 28px 40px;
    }
    .splash-logo-wrap {
      display: flex; align-items: center; gap: 12px;
      animation: fadeInDown 0.6s ease both;
    }
    .splash-logo-box {
      width: 46px; height: 46px;
      background: var(--primary, #E8742A);
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 22px;
      box-shadow: 0 4px 20px rgba(232,116,42,0.50);
    }
    .splash-brand {
      display: flex; flex-direction: column; line-height: 1.1;
    }
    .splash-brand strong {
      font-size: 20px; font-weight: 800; color: #fff;
      letter-spacing: -0.3px;
    }
    .splash-brand span {
      font-size: 10px; font-weight: 500;
      color: rgba(255,255,255,0.60);
      letter-spacing: 1.5px; text-transform: uppercase;
    }

    /* ── Main content area ── */
    .splash-main {
      position: relative; z-index: 3;
      margin-top: auto;
      padding: 0 40px 52px;
      max-width: 680px;
    }

    .splash-tag {
      display: inline-flex; align-items: center; gap: 8px;
      background: rgba(232,116,42,0.18);
      border: 1px solid rgba(232,116,42,0.40);
      backdrop-filter: blur(6px);
      color: #FDB07A;
      padding: 6px 16px; border-radius: 9999px;
      font-size: 12px; font-weight: 600; letter-spacing: 0.8px;
      text-transform: uppercase; margin-bottom: 20px;
      animation: fadeInUp 0.6s 0.1s ease both;
    }
    .splash-tag-dot {
      width: 6px; height: 6px; border-radius: 50%;
      background: #FDB07A; flex-shrink: 0;
    }

    .splash-headline {
      font-size: clamp(32px, 5vw, 52px);
      font-weight: 900; color: #fff;
      line-height: 1.15; letter-spacing: -0.5px;
      margin-bottom: 18px;
      animation: fadeInUp 0.6s 0.2s ease both;
      text-shadow: 0 2px 20px rgba(0,0,0,0.30);
    }
    .splash-headline em {
      font-style: normal;
      background: linear-gradient(135deg, #F5A623, #E8742A);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .splash-sub {
      font-size: 16px; color: rgba(255,255,255,0.72);
      line-height: 1.70; max-width: 480px;
      margin-bottom: 36px;
      animation: fadeInUp 0.6s 0.3s ease both;
    }

    /* ── CTA Button ── */
    .splash-btn {
      display: inline-flex; align-items: center; gap: 12px;
      background: var(--primary, #E8742A); color: #fff;
      padding: 18px 40px; border-radius: 16px;
      font-family: 'Poppins', sans-serif;
      font-size: 16px; font-weight: 700;
      border: none; cursor: pointer;
      box-shadow: 0 6px 28px rgba(232,116,42,0.50);
      transition: all 0.3s ease;
      animation: fadeInUp 0.6s 0.4s ease both;
      text-decoration: none;
    }
    .splash-btn:hover {
      background: #C45E18;
      transform: translateY(-3px);
      box-shadow: 0 12px 40px rgba(232,116,42,0.60);
    }
    .splash-btn:active { transform: scale(0.97); }
    .splash-btn-arrow {
      width: 32px; height: 32px; border-radius: 8px;
      background: rgba(255,255,255,0.20);
      display: flex; align-items: center; justify-content: center;
      font-size: 16px; transition: transform 0.2s ease;
    }
    .splash-btn:hover .splash-btn-arrow { transform: translateX(4px); }

    /* ── Trust row ── */
    .splash-trust {
      display: flex; align-items: center; gap: 24px;
      margin-top: 28px;
      animation: fadeInUp 0.6s 0.5s ease both;
      flex-wrap: wrap;
    }
    .trust-pill {
      display: flex; align-items: center; gap: 8px;
      color: rgba(255,255,255,0.70);
      font-size: 12px; font-weight: 500;
    }
    .trust-pill-icon {
      width: 28px; height: 28px; border-radius: 8px;
      background: rgba(255,255,255,0.10);
      border: 1px solid rgba(255,255,255,0.15);
      display: flex; align-items: center; justify-content: center;
      font-size: 14px;
    }

    /* ── Right floating service cards ── */
    .splash-services {
      position: absolute; right: 48px; top: 50%;
      transform: translateY(-50%);
      z-index: 3;
      display: flex; flex-direction: column; gap: 12px;
      animation: fadeInRight 0.7s 0.4s ease both;
    }
    .svc-card {
      background: rgba(255,255,255,0.12);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(255,255,255,0.18);
      border-radius: 16px; padding: 16px 20px;
      display: flex; align-items: center; gap: 14px;
      cursor: pointer; transition: all 0.3s ease;
      min-width: 200px;
      text-decoration: none; color: inherit;
    }
    .svc-card:hover {
      background: rgba(232,116,42,0.20);
      border-color: rgba(232,116,42,0.45);
      transform: translateX(-4px);
    }
    .svc-card-icon {
      width: 42px; height: 42px; border-radius: 12px;
      background: rgba(232,116,42,0.25);
      display: flex; align-items: center; justify-content: center;
      font-size: 20px; flex-shrink: 0;
    }
    .svc-card-info { flex: 1; }
    .svc-card-name { font-size: 13px; font-weight: 700; color: #fff; }
    .svc-card-desc { font-size: 11px; color: rgba(255,255,255,0.60); margin-top: 2px; }
    .svc-card-arrow { font-size: 16px; color: rgba(255,255,255,0.45); }

    /* ── Role selector bottom sheet ── */
    .role-overlay {
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.60);
      z-index: 500;
      display: flex; align-items: flex-end; justify-content: center;
      opacity: 0; pointer-events: none;
      transition: opacity 0.35s ease;
    }
    .role-overlay.open { opacity: 1; pointer-events: all; }

    .role-sheet {
      background: #fff;
      width: 100%; max-width: 560px;
      border-radius: 28px 28px 0 0;
      padding: 12px 32px 48px;
      transform: translateY(100%);
      transition: transform 0.45s cubic-bezier(0.34, 1.3, 0.64, 1);
    }
    .role-overlay.open .role-sheet { transform: translateY(0); }

    .role-handle {
      width: 44px; height: 4px;
      background: #e0e0e0; border-radius: 2px;
      margin: 0 auto 28px;
    }
    .role-sheet-header { text-align: center; margin-bottom: 28px; }
    .role-sheet-header h2 {
      font-size: 22px; font-weight: 800;
      color: var(--text-dark, #1A1108);
      margin-bottom: 6px;
    }
    .role-sheet-header p {
      font-size: 14px; color: var(--text-muted, #9B8B7E);
    }

    .role-cards { display: flex; flex-direction: column; gap: 14px; }
    .role-card {
      display: flex; align-items: center; gap: 18px;
      padding: 20px 22px;
      border-radius: 18px;
      border: 2px solid #EDE4DA;
      text-decoration: none; color: inherit;
      cursor: pointer; transition: all 0.3s ease;
      background: #FAFAF9;
    }
    .role-card:hover {
      border-color: var(--primary, #E8742A);
      background: rgba(232,116,42,0.04);
      transform: translateX(4px);
      box-shadow: 0 4px 20px rgba(232,116,42,0.15);
    }
    .role-icon-box {
      width: 54px; height: 54px; border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      font-size: 26px; flex-shrink: 0;
    }
    .role-icon-box.customer { background: rgba(232,116,42,0.12); }
    .role-icon-box.admin    { background: rgba(59,130,246,0.10); }
    .role-card-info { flex: 1; }
    .role-card-info strong {
      display: block; font-size: 15px; font-weight: 700;
      color: #1A1108; margin-bottom: 3px;
    }
    .role-card-info span { font-size: 12px; color: #9B8B7E; }
    .role-card-chevron { font-size: 22px; color: #C4B4A8; transition: all 0.2s ease; }
    .role-card:hover .role-card-chevron { color: var(--primary, #E8742A); transform: translateX(2px); }

    /* ── Responsive ── */
    @media (max-width: 900px) {
      .splash-services { display: none; }
      .splash-topbar { padding: 24px 28px; }
      .splash-main   { padding: 0 28px 48px; }
    }
    @media (max-width: 600px) {
      html, body { overflow: auto; }
      .splash-page { height: auto; min-height: 100vh; overflow: auto; }
      .splash-overlay { background: linear-gradient(to bottom, rgba(0,0,0,0.1) 0%, rgba(15,8,0,0.88) 65%, rgba(15,8,0,0.96) 100%); }
      .splash-topbar { padding: 20px 20px; }
      .splash-main   { padding: 0 20px 44px; }
      .splash-headline { font-size: 30px; }
      .splash-sub    { font-size: 14px; }
      .splash-btn    { width: 100%; justify-content: center; padding: 16px 24px; }
      .role-sheet    { padding: 12px 20px 40px; border-radius: 24px 24px 0 0; }
      .role-card     { padding: 16px 18px; }
    }
  </style>
</head>
<body>

<div class="splash-page" id="splashPage">
  <div class="splash-bg" id="splashBg"></div>
  <div class="splash-overlay"></div>

  <!-- Top bar -->
  <div class="splash-topbar">
    <div class="splash-logo-wrap">
      <div class="splash-logo-box">🐾</div>
      <div class="splash-brand">
        <strong>PawCare</strong>
        <span>All In One Dog Care</span>
      </div>
    </div>
  </div>

  <!-- Right floating service cards (desktop) -->
  <div class="splash-services">
    <div class="svc-card">
      <div class="svc-card-icon">✂️</div>
      <div class="svc-card-info">
        <div class="svc-card-name">Pet Grooming</div>
        <div class="svc-card-desc">Professional styling</div>
      </div>
      <span class="svc-card-arrow">›</span>
    </div>
    <div class="svc-card">
      <div class="svc-card-icon">🦮</div>
      <div class="svc-card-info">
        <div class="svc-card-name">Pet Walking</div>
        <div class="svc-card-desc">Safe daily walks</div>
      </div>
      <span class="svc-card-arrow">›</span>
    </div>
    <div class="svc-card">
      <div class="svc-card-icon">🏨</div>
      <div class="svc-card-info">
        <div class="svc-card-name">Pet Hotel</div>
        <div class="svc-card-desc">Luxury boarding</div>
      </div>
      <span class="svc-card-arrow">›</span>
    </div>
    <div class="svc-card">
      <div class="svc-card-icon">🚗</div>
      <div class="svc-card-info">
        <div class="svc-card-name">Pet Taxi</div>
        <div class="svc-card-desc">Safe transport</div>
      </div>
      <span class="svc-card-arrow">›</span>
    </div>
  </div>

  <!-- Bottom main content -->
  <div class="splash-main">
    <div class="splash-tag">
      <span class="splash-tag-dot"></span>
      All-in-one dog care platform
    </div>

    <h1 class="splash-headline">
      The Best Care<br>
      for Your <em>Furry</em><br>
      Friends
    </h1>

    <p class="splash-sub">
      Professional grooming, walking, and wellness services delivered right to your doorstep. Everything your dog needs, in one place.
    </p>

    <button class="splash-btn" id="getStartedBtn">
      Get Started
      <span class="splash-btn-arrow">→</span>
    </button>

    <div class="splash-trust">
      <div class="trust-pill">
        <div class="trust-pill-icon">🛡️</div>
        Trusted Professionals
      </div>
      <div class="trust-pill">
        <div class="trust-pill-icon">❤️</div>
        Health First
      </div>
      <div class="trust-pill">
        <div class="trust-pill-icon">⭐</div>
        4.9 Rating
      </div>
    </div>
  </div>
</div>

<!-- Role selector bottom sheet -->
<div class="role-overlay" id="roleOverlay">
  <div class="role-sheet" id="roleSheet">
    <div class="role-handle"></div>
    <div class="role-sheet-header">
      <h2>Welcome to PawCare 🐾</h2>
      <p>Choose how you want to continue</p>
    </div>
    <div class="role-cards">
      <a href="<?= APP_URL ?>/auth/login.php" class="role-card">
        <div class="role-icon-box customer">🐶</div>
        <div class="role-card-info">
          <strong>Customer Login</strong>
          <span>Book services for your beloved pet</span>
        </div>
        <span class="role-card-chevron">›</span>
      </a>
      <a href="<?= APP_URL ?>/admin/login.php" class="role-card">
        <div class="role-icon-box admin">⚙️</div>
        <div class="role-card-info">
          <strong>Admin Login</strong>
          <span>Manage services and operations</span>
        </div>
        <span class="role-card-chevron">›</span>
      </a>
    </div>
  </div>
</div>

<script>
  // Kenwood Ken Burns effect trigger
  window.addEventListener('load', () => {
    document.getElementById('splashPage').classList.add('loaded');
  });

  // CTA button → open bottom sheet
  document.getElementById('getStartedBtn').addEventListener('click', () => {
    document.getElementById('roleOverlay').classList.add('open');
  });

  // Close overlay when clicking outside sheet
  document.getElementById('roleOverlay').addEventListener('click', (e) => {
    if (e.target === document.getElementById('roleOverlay')) {
      document.getElementById('roleOverlay').classList.remove('open');
    }
  });

  // Close on ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('roleOverlay').classList.remove('open');
  });

  // Service card clicks also open the sheet
  document.querySelectorAll('.svc-card').forEach(card => {
    card.addEventListener('click', () => {
      document.getElementById('roleOverlay').classList.add('open');
    });
  });
</script>
</body>
</html>
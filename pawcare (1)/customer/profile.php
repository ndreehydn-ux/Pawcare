<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location:'.APP_URL.'/auth/login.php'); exit; }

$activePage = 'profile';
$avatarUrl  = 'https://ui-avatars.com/api/?name='.urlencode($user['name'])
            . '&background=E8742A&color=fff&size=160&bold=true';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Profile — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/profile.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-wrapper">

<?= renderFlash() ?>

<!-- ── Header ── -->
<header class="page-header">
  <a href="<?= APP_URL ?>/customer/home.php" class="back-btn">←</a>
  <h2>Profile</h2>
  <div style="width:36px"></div>
</header>

<!-- ── Avatar Card ── -->
<div class="profile-avatar-card animate-fade-in-up">
  <div class="profile-avatar-wrap">
    <img src="<?= $avatarUrl ?>" alt="<?= htmlspecialchars($user['name']) ?>" class="profile-avatar-img">
    <button class="profile-avatar-edit" title="Ganti foto">📷</button>
  </div>
  <h3 class="profile-name"><?= htmlspecialchars($user['name']) ?></h3>
  <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
  <a href="<?= APP_URL ?>/customer/profile.php?edit=1" class="profile-edit-btn">Edit Profile</a>
  <a href="#" class="profile-community-btn">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    Join Community
  </a>
</div>

<!-- ── Menu Items ── -->
<div class="profile-menu animate-fade-in-up">

  <a href="<?= APP_URL ?>/profile/savedaddress.php" class="profile-menu-item">
    <div class="pmi-icon" style="background:rgba(232,116,42,.10);color:#E8742A">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
    </div>
    <div class="pmi-text">
      <strong>Alamat Tersimpan</strong>
      <span>Kelola alamat pengiriman</span>
    </div>
    <span class="pmi-arrow">›</span>
  </a>

  <a href="<?= APP_URL ?>/profile/faq.php" class="profile-menu-item">
    <div class="pmi-icon" style="background:rgba(59,130,246,.10);color:#3b82f6">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    </div>
    <div class="pmi-text">
      <strong>Bantuan &amp; FAQ</strong>
      <span>Pertanyaan yang sering diajukan</span>
    </div>
    <span class="pmi-arrow">›</span>
  </a>

  <a href="<?= APP_URL ?>/profile/terms.php" class="profile-menu-item">
    <div class="pmi-icon" style="background:rgba(34,197,94,.10);color:#22c55e">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </div>
    <div class="pmi-text">
      <strong>Syarat &amp; Ketentuan</strong>
      <span>Aturan penggunaan layanan</span>
    </div>
    <span class="pmi-arrow">›</span>
  </a>

  <a href="<?= APP_URL ?>/profile/privacy.php" class="profile-menu-item" style="border-bottom:none">
    <div class="pmi-icon" style="background:rgba(139,92,246,.10);color:#8b5cf6">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    </div>
    <div class="pmi-text">
      <strong>Data &amp; Privacy Policy</strong>
      <span>Kebijakan privasi kami</span>
    </div>
    <span class="pmi-arrow">›</span>
  </a>

</div>

<!-- ── Logout ── -->
<div class="profile-logout-wrap animate-fade-in-up">
  <a href="<?= APP_URL ?>/auth/logout.php" class="profile-logout-btn"
     onclick="return confirm('Yakin ingin keluar?')">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    Log Out
  </a>
</div>

<!-- ── Social ── -->
<div class="profile-social animate-fade-in-up">
  <p>Find us on social media</p>
  <div class="profile-social-icons">
    <a href="#" class="ps-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
      <span>@pawcare.id</span>
    </a>
    <a href="#" class="ps-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 1 1-2.09-2.78V9.01a6.34 6.34 0 1 0 5.54 6.29V8.69a8.21 8.21 0 0 0 4.79 1.52V6.76a4.85 4.85 0 0 1-1.02-.07z"/></svg>
      <span>@pawcare.id</span>
    </a>
    <a href="#" class="ps-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
      <span>@pawcareid</span>
    </a>
    <a href="#" class="ps-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M23.495 6.205a3.007 3.007 0 0 0-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 0 0 .527 6.205a31.247 31.247 0 0 0-.522 5.805 31.247 31.247 0 0 0 .522 5.783 3.007 3.007 0 0 0 2.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 0 0 2.088-2.088 31.247 31.247 0 0 0 .5-5.783 31.247 31.247 0 0 0-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/></svg>
      <span>Paw Care</span>
    </a>
  </div>
</div>

<?php require_once __DIR__ . '/../components/navbar.php'; ?>

</div>

<style>
/* Profile page extra styles */
.profile-avatar-card {
  background:#fff;
  padding:32px 20px 24px;
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:8px;
  border-bottom:8px solid #F9F5F0;
}
.profile-avatar-wrap {
  position:relative;
  width:88px; height:88px;
  margin-bottom:4px;
}
.profile-avatar-img {
  width:88px; height:88px;
  border-radius:50%;
  object-fit:cover;
  border:3px solid #fff;
  box-shadow:0 4px 16px rgba(0,0,0,.14);
  display:block;
}
.profile-avatar-edit {
  position:absolute;
  bottom:1px; right:1px;
  width:26px; height:26px;
  border-radius:50%;
  background:#E8742A;
  border:2.5px solid #fff;
  color:#fff;
  font-size:12px;
  display:flex; align-items:center; justify-content:center;
  cursor:pointer;
  transition:.2s;
}
.profile-avatar-edit:hover { background:#C45E18; }
.profile-name  { font-size:18px; font-weight:800; color:#1A1108; }
.profile-email { font-size:12px; color:#9B8B7E; }
.profile-edit-btn {
  background:#E8742A;
  color:#fff;
  border:none;
  border-radius:20px;
  padding:8px 28px;
  font-size:13px; font-weight:700;
  font-family:'Poppins',sans-serif;
  cursor:pointer;
  margin-top:4px;
  text-decoration:none;
  display:inline-block;
  transition:all .2s;
}
.profile-edit-btn:hover { background:#C45E18; transform:translateY(-1px); }
.profile-community-btn {
  display:inline-flex;
  align-items:center;
  gap:6px;
  background:transparent;
  color:#E8742A;
  border:1.5px solid #E8742A;
  border-radius:20px;
  padding:7px 20px;
  font-size:12px; font-weight:600;
  font-family:'Poppins',sans-serif;
  cursor:pointer;
  text-decoration:none;
  transition:.2s;
}
.profile-community-btn:hover { background:rgba(232,116,42,.06); }

/* Menu */
.profile-menu {
  background:#fff;
  margin:0;
  border-bottom:8px solid #F9F5F0;
}
.profile-menu-item {
  display:flex;
  align-items:center;
  gap:14px;
  padding:16px 20px;
  border-bottom:1px solid #F5EAE0;
  text-decoration:none;
  color:inherit;
  transition:.2s;
}
.profile-menu-item:hover { background:#FFF8F4; }
.pmi-icon {
  width:40px; height:40px;
  border-radius:12px;
  display:flex; align-items:center; justify-content:center;
  flex-shrink:0;
}
.pmi-text { flex:1; }
.pmi-text strong { display:block; font-size:14px; font-weight:600; color:#1A1108; }
.pmi-text span   { font-size:11px; color:#9B8B7E; }
.pmi-arrow { font-size:20px; color:#C4B4A8; font-weight:700; }

/* Logout */
.profile-logout-wrap { padding:16px 20px; border-bottom:8px solid #F9F5F0; }
.profile-logout-btn {
  display:flex; align-items:center; justify-content:center; gap:8px;
  width:100%;
  padding:14px;
  background:#fff;
  border:1.5px solid #F5EAE0;
  border-radius:14px;
  font-size:14px; font-weight:600;
  color:#1A1108;
  font-family:'Poppins',sans-serif;
  cursor:pointer;
  text-decoration:none;
  transition:.2s;
  box-shadow:0 2px 10px rgba(0,0,0,.05);
}
.profile-logout-btn:hover { background:#FEF2F2; color:#ef4444; border-color:#fecaca; }

/* Social */
.profile-social { padding:20px; text-align:center; }
.profile-social p { font-size:11px; color:#9B8B7E; margin-bottom:12px; text-transform:uppercase; letter-spacing:1px; font-weight:600; }
.profile-social-icons { display:flex; justify-content:center; flex-wrap:wrap; gap:8px; }
.ps-icon {
  display:flex; align-items:center; gap:5px;
  background:#F9F5F0;
  color:#6B5B4E;
  padding:7px 12px;
  border-radius:20px;
  font-size:10px; font-weight:500;
  text-decoration:none;
  border:1px solid #EDE4DA;
  transition:.2s;
}
.ps-icon:hover { background:#FFF3E6; color:#E8742A; border-color:#E8742A; }
</style>

<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
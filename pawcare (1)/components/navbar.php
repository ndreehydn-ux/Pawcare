<?php
/**
 * PawCare — Customer Bottom Navbar
 * Usage: <?php $activePage = 'home'; require_once ROOT . '/components/navbar.php'; ?>
 * $activePage: 'home' | 'shop' | 'bookings' | 'profile'
 */
if (!isset($activePage)) $activePage = '';
$cartCount = function_exists('getCartCount') ? getCartCount() : 0;
?>
<nav class="bottom-navbar" id="bottomNavbar">

  <a href="<?= APP_URL ?>/customer/home.php"
     class="nav-item <?= $activePage === 'home' ? 'active' : '' ?>">
    <span class="nav-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
    </span>
    <span class="nav-label">Home</span>
  </a>

  <a href="<?= APP_URL ?>/customer/shop.php"
     class="nav-item <?= $activePage === 'shop' ? 'active' : '' ?>">
    <span class="nav-icon nav-icon--cart">
      <?php if ($cartCount > 0): ?>
        <span class="nav-badge"><?= $cartCount > 9 ? '9+' : $cartCount ?></span>
      <?php endif; ?>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
        <line x1="3" y1="6" x2="21" y2="6"/>
        <path d="M16 10a4 4 0 0 1-8 0"/>
      </svg>
    </span>
    <span class="nav-label">Shop</span>
  </a>

  <a href="<?= APP_URL ?>/customer/bookings.php"
     class="nav-item <?= $activePage === 'bookings' ? 'active' : '' ?>">
    <span class="nav-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
        <line x1="16" y1="2" x2="16" y2="6"/>
        <line x1="8"  y1="2" x2="8"  y2="6"/>
        <line x1="3"  y1="10" x2="21" y2="10"/>
      </svg>
    </span>
    <span class="nav-label">Bookings</span>
  </a>

  <a href="<?= APP_URL ?>/customer/profile.php"
     class="nav-item <?= $activePage === 'profile' ? 'active' : '' ?>">
    <span class="nav-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
    </span>
    <span class="nav-label">Profile</span>
  </a>

</nav>

<style>
/* ─── Bottom Navbar ─────────────────────────────────── */
.bottom-navbar {
  position: fixed;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 430px;
  max-width: 100vw;
  height: 64px;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: space-around;
  border-top: 1px solid #f0ece8;
  box-shadow: 0 -4px 20px rgba(0,0,0,.07);
  z-index: 200;
  padding-bottom: env(safe-area-inset-bottom, 0px);
  box-sizing: border-box;
}

.nav-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  text-decoration: none;
  color: #bbb;
  font-size: 10px;
  font-weight: 500;
  font-family: 'Poppins', sans-serif;
  transition: color .2s ease;
  flex: 1;
  padding: 6px 0;
  position: relative;
}

.nav-item.active {
  color: #E8742A;
}

.nav-item:active { opacity: .7; }

.nav-icon {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px; height: 28px;
}

.nav-item svg {
  transition: stroke .2s ease;
}

.nav-item.active svg {
  stroke: #E8742A;
}

.nav-badge {
  position: absolute;
  top: -5px; right: -7px;
  background: #E8742A;
  color: #fff;
  font-size: 9px;
  font-weight: 700;
  border-radius: 10px;
  padding: 1px 5px;
  min-width: 16px;
  text-align: center;
  line-height: 1.5;
  border: 2px solid #fff;
}

.nav-label { line-height: 1; }

/* Active indicator dot */
.nav-item.active::after {
  content: '';
  display: block;
  width: 4px; height: 4px;
  background: #E8742A;
  border-radius: 50%;
  position: absolute;
  bottom: 2px;
  left: 50%;
  transform: translateX(-50%);
}

/* Body padding so content clears nav */
body {
  padding-bottom: calc(64px + env(safe-area-inset-bottom, 0px));
}
</style>
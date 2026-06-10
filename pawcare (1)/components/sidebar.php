<?php
/**
 * PawCare — Admin Sidebar Component
 * Usage: <?php $activeSection = 'grooming'; require_once ROOT . '/components/sidebar.php'; ?>
 * $activeSection: grooming|hotel|walking|taxi|shop|staff|income|analytics|settings
 */
if (!isset($activeSection)) $activeSection = '';
$admin      = function_exists('getCurrentAdmin') ? getCurrentAdmin() : null;
$adminName  = htmlspecialchars($admin['name']  ?? 'Admin');
$adminRole  = ucfirst($admin['role'] ?? 'admin');

$menu = [
  'SERVICE' => [
    ['key'=>'grooming', 'label'=>'Grooming',     'icon'=>'✂️',  'href'=> APP_URL.'/admin/bookings.php?service=grooming'],
    ['key'=>'hotel',    'label'=>'Pet Hotel',    'icon'=>'🏨',  'href'=> APP_URL.'/admin/bookings.php?service=hotel'],
    ['key'=>'walking',  'label'=>'Pet Walking',  'icon'=>'🦮',  'href'=> APP_URL.'/admin/bookings.php?service=walking'],
    ['key'=>'taxi',     'label'=>'Pet Taxi',     'icon'=>'🚗',  'href'=> APP_URL.'/admin/bookings.php?service=taxi'],
    ['key'=>'shop',     'label'=>'Shop',         'icon'=>'🛍️', 'href'=> APP_URL.'/admin/products.php'],
  ],
  'MANAGEMENT' => [
    ['key'=>'staff',    'label'=>'Staff Management','icon'=>'👥','href'=> APP_URL.'/admin/staff.php'],
  ],
  'REPORTS & FINANCE' => [
    ['key'=>'income',    'label'=>'Income Report',      'icon'=>'📋','href'=> APP_URL.'/admin/reports.php'],
    ['key'=>'analytics', 'label'=>'Reports & Analytics','icon'=>'📊','href'=> APP_URL.'/admin/analytics.php'],
  ],
  'SYSTEM' => [
    ['key'=>'settings','label'=>'Settings','icon'=>'⚙️','href'=> APP_URL.'/admin/settings.php'],
  ],
];
?>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="admin-sidebar" id="adminSidebar">

  <!-- Brand -->
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon">🐾</div>
    <div class="sidebar-brand-text">
      <strong>PawCare</strong>
      <span>Admin Panel</span>
    </div>
  </div>

  <!-- Nav -->
  <nav class="sidebar-nav" id="sidebarNav">
    <?php foreach ($menu as $group => $items): ?>
      <p class="sidebar-group-label"><?= $group ?></p>
      <?php foreach ($items as $item):
        $isActive = $activeSection === $item['key'];
      ?>
        <a href="<?= htmlspecialchars($item['href']) ?>"
           class="sidebar-nav-item<?= $isActive ? ' active' : '' ?>">
          <span class="sidebar-nav-icon"><?= $item['icon'] ?></span>
          <span class="sidebar-nav-label"><?= htmlspecialchars($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <!-- User + Logout -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar">
        <?= strtoupper(substr($adminName, 0, 1)) ?>
      </div>
      <div class="sidebar-user-info">
        <strong><?= $adminName ?></strong>
        <span><?= $adminRole ?></span>
      </div>
    </div>
    <a href="<?= APP_URL ?>/auth/logout.php?role=admin" class="sidebar-logout-btn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Log Out
    </a>
  </div>

</aside>

<!-- Mobile toggle button -->
<button class="sidebar-toggle-btn" id="sidebarToggleBtn"
        onclick="openSidebar()" aria-label="Open menu">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="3" y1="6"  x2="21" y2="6"/>
    <line x1="3" y1="12" x2="21" y2="12"/>
    <line x1="3" y1="18" x2="21" y2="18"/>
  </svg>
</button>

<style>
/* ─── Admin Sidebar ─────────────────────────────────── */
:root { --sidebar-w: 240px; }

.admin-sidebar {
  width: var(--sidebar-w);
  min-height: 100vh;
  background: #fff;
  border-right: 1px solid #F0EAE2;
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  z-index: 300;
  box-shadow: 2px 0 16px rgba(0,0,0,.06);
  overflow-y: auto;
  overflow-x: hidden;
  transition: transform .3s cubic-bezier(.4,0,.2,1);
}

/* Brand */
.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 20px 16px 16px;
  border-bottom: 1px solid #F5EAE0;
  flex-shrink: 0;
}
.sidebar-brand-icon {
  width: 38px; height: 38px;
  background: #E8742A;
  border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  font-size: 18px;
  flex-shrink: 0;
}
.sidebar-brand-text strong {
  display: block;
  font-size: 14px;
  font-weight: 800;
  color: #1A1108;
  line-height: 1;
}
.sidebar-brand-text span {
  font-size: 9px;
  color: #C4B4A8;
  text-transform: uppercase;
  letter-spacing: 1px;
}

/* Nav */
.sidebar-nav {
  flex: 1;
  padding: 10px 0 16px;
  overflow-y: auto;
}
.sidebar-group-label {
  font-size: 9px;
  font-weight: 700;
  color: #C4B4A8;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  padding: 14px 18px 4px;
}
.sidebar-nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 18px;
  text-decoration: none;
  color: #6B5B4E;
  font-size: 13px;
  font-weight: 500;
  transition: background .15s, color .15s;
  position: relative;
  border-radius: 0;
}
.sidebar-nav-item:hover {
  background: #FFF3E6;
  color: #E8742A;
}
.sidebar-nav-item.active {
  background: #FFF3E6;
  color: #E8742A;
  font-weight: 700;
}
.sidebar-nav-item.active::before {
  content: '';
  position: absolute;
  left: 0; top: 6px; bottom: 6px;
  width: 3px;
  background: #E8742A;
  border-radius: 0 4px 4px 0;
}
.sidebar-nav-icon { font-size: 15px; width: 20px; text-align: center; flex-shrink: 0; }
.sidebar-nav-label { flex: 1; }

/* Footer */
.sidebar-footer {
  padding: 14px 16px;
  border-top: 1px solid #F5EAE0;
  flex-shrink: 0;
}
.sidebar-user {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
  padding: 8px;
  border-radius: 12px;
  background: #FFF8F4;
}
.sidebar-user-avatar {
  width: 34px; height: 34px;
  border-radius: 50%;
  background: #E8742A;
  color: #fff;
  font-size: 14px;
  font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.sidebar-user-info strong {
  display: block;
  font-size: 12px;
  font-weight: 700;
  color: #1A1108;
  line-height: 1.2;
}
.sidebar-user-info span {
  font-size: 10px;
  color: #C4B4A8;
  text-transform: capitalize;
}
.sidebar-logout-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 9px 14px;
  border-radius: 10px;
  border: 1.5px solid #FDDCCC;
  color: #E8742A;
  text-decoration: none;
  font-size: 12px;
  font-weight: 600;
  background: #fff;
  transition: background .2s;
}
.sidebar-logout-btn:hover { background: #FFF3E6; }

/* Admin layout helper */
.admin-layout { display: flex; min-height: 100vh; }
.admin-main {
  margin-left: var(--sidebar-w);
  flex: 1;
  min-height: 100vh;
  background: #F9F5F0;
  padding: 24px;
}

/* Mobile */
.sidebar-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 299;
  backdrop-filter: blur(2px);
}
.sidebar-overlay.open { display: block; }

.sidebar-toggle-btn {
  display: none;
  position: fixed;
  top: 14px; left: 14px;
  z-index: 301;
  background: #fff;
  border: 1px solid #F0EAE2;
  border-radius: 10px;
  width: 38px; height: 38px;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 10px rgba(0,0,0,.10);
  cursor: pointer;
  color: #1A1108;
}

@media (max-width: 900px) {
  .admin-sidebar { transform: translateX(-100%); }
  .admin-sidebar.open { transform: translateX(0); }
  .sidebar-toggle-btn { display: flex; }
  .admin-main { margin-left: 0; }
}
</style>

<script>
function openSidebar() {
  document.getElementById('adminSidebar').classList.add('open');
  document.getElementById('sidebarOverlay').classList.add('open');
}
function closeSidebar() {
  document.getElementById('adminSidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('open');
}
</script>
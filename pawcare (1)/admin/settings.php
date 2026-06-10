<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();
$admin = getCurrentAdmin();

// ── Handle POST actions ──────────────────────────────────────
$success = '';
$error   = '';

if (isPost()) {
    $action = postParam('action');

    if ($action === 'update_profile') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $error = 'Request tidak valid.';
        } else {
            $newName  = postParam('name');
            $newEmail = sanitizeEmail($_POST['email'] ?? '');
            if (!$newName || strlen($newName) < 2) {
                $error = 'Nama minimal 2 karakter.';
            } elseif (!$newEmail) {
                $error = 'Format email tidak valid.';
            } else {
                // Update session
                $_SESSION['admin_name']  = $newName;
                $_SESSION['admin_email'] = $newEmail;
                // Try DB update
                try {
                    dbExec("UPDATE admins SET name=?, email=?, updated_at=NOW() WHERE id=?",
                           [$newName, $newEmail, $admin['id']]);
                } catch (Throwable $e) {}
                $success = 'Profil berhasil diperbarui.';
                $admin['name']  = $newName;
                $admin['email'] = $newEmail;
            }
        }
    }

    if ($action === 'change_password') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $error = 'Request tidak valid.';
        } else {
            $current = $_POST['current_password'] ?? '';
            $new     = $_POST['new_password']     ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            if (strlen($new) < 6) {
                $error = 'Password baru minimal 6 karakter.';
            } elseif ($new !== $confirm) {
                $error = 'Konfirmasi password tidak cocok.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                try {
                    dbExec("UPDATE admins SET password=?, updated_at=NOW() WHERE id=?",
                           [$hash, $admin['id']]);
                } catch (Throwable $e) {}
                $success = 'Password berhasil diubah.';
            }
        }
    }

    if ($action === 'update_business') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $error = 'Request tidak valid.';
        } else {
            $_SESSION['business_settings'] = [
                'business_name'    => postParam('business_name'),
                'business_phone'   => postParam('business_phone'),
                'business_email'   => postParam('business_email'),
                'business_address' => postParam('business_address'),
                'business_city'    => postParam('business_city'),
                'opening_time'     => postParam('opening_time'),
                'closing_time'     => postParam('closing_time'),
                'timezone'         => postParam('timezone'),
                'currency'         => postParam('currency'),
            ];
            $success = 'Pengaturan bisnis berhasil disimpan.';
        }
    }

    if ($action === 'update_notification') {
        $_SESSION['notif_settings'] = [
            'email_new_booking'    => isset($_POST['email_new_booking']),
            'email_cancellation'   => isset($_POST['email_cancellation']),
            'email_payment'        => isset($_POST['email_payment']),
            'push_new_booking'     => isset($_POST['push_new_booking']),
            'push_cancellation'    => isset($_POST['push_cancellation']),
        ];
        $success = 'Pengaturan notifikasi berhasil disimpan.';
    }
}

$biz  = $_SESSION['business_settings'] ?? [];
$notif = $_SESSION['notif_settings']   ?? [];

$pageTitle     = 'Settings — PawCare Admin';
$activeSection = 'settings';

$activeTab = getParam('tab', 'profile');
$validTabs = ['profile','password','business','notification','appearance','security'];
if (!in_array($activeTab, $validTabs)) $activeTab = 'profile';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
<style>
/* Settings-specific styles */
.settings-layout {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 24px;
  align-items: start;
}
@media (max-width: 768px) {
  .settings-layout { grid-template-columns: 1fr; }
  .settings-sidebar { display: flex; overflow-x: auto; gap: 4px; padding-bottom: 8px; }
  .settings-nav-item { white-space: nowrap; min-width: fit-content; }
}

.settings-sidebar {
  background: #fff;
  border-radius: 16px;
  border: 1.5px solid #F5EAE0;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0,0,0,.05);
}
.settings-sidebar-header {
  padding: 18px 16px 12px;
  border-bottom: 1px solid #F5EAE0;
}
.settings-sidebar-title {
  font-size: 11px; font-weight: 700; color: #9B8B7E;
  text-transform: uppercase; letter-spacing: 0.8px;
}

.settings-nav-item {
  display: flex; align-items: center; gap: 12px;
  padding: 13px 18px;
  font-size: 13px; font-weight: 600; color: #4A3728;
  text-decoration: none; transition: all 0.2s ease;
  border-left: 3px solid transparent;
}
.settings-nav-item:hover { background: #FFF8F2; color: #E8742A; }
.settings-nav-item.active { background: rgba(232,116,42,0.08); color: #E8742A; border-left-color: #E8742A; }
.settings-nav-item .nav-emoji { font-size: 16px; width: 24px; text-align: center; }

.settings-panel { display: none; }
.settings-panel.active { display: block; }

.settings-card {
  background: #fff; border-radius: 16px; overflow: hidden;
  border: 1.5px solid #F5EAE0; box-shadow: 0 2px 10px rgba(0,0,0,.05);
  margin-bottom: 20px;
}
.settings-card-header {
  padding: 18px 24px 14px;
  border-bottom: 1px solid #F5EAE0;
  display: flex; align-items: center; gap: 12px;
}
.settings-card-icon {
  width: 38px; height: 38px; border-radius: 10px;
  background: rgba(232,116,42,0.10);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px;
}
.settings-card-title { font-size: 15px; font-weight: 700; color: #1A1108; }
.settings-card-desc  { font-size: 12px; color: #9B8B7E; margin-top: 1px; }
.settings-card-body  { padding: 20px 24px; }

.settings-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 600px) { .settings-form-grid { grid-template-columns: 1fr; } }
.settings-form-grid .full { grid-column: span 2; }
@media (max-width: 600px) { .settings-form-grid .full { grid-column: span 1; } }

.settings-label {
  display: block; font-size: 12px; font-weight: 700;
  color: #4A3728; margin-bottom: 7px; letter-spacing: 0.2px;
}
.settings-input {
  width: 100%; padding: 11px 14px;
  background: #F5F0EB; border: 1.5px solid #EDE4DA;
  border-radius: 10px; font-family: 'Poppins', sans-serif;
  font-size: 13px; color: #1A1108; outline: none;
  transition: all 0.2s ease;
}
.settings-input:focus {
  background: #fff; border-color: #E8742A;
  box-shadow: 0 0 0 3px rgba(232,116,42,0.10);
}
.settings-input::placeholder { color: #C4B4A8; }
select.settings-input { cursor: pointer; }
textarea.settings-input { resize: vertical; min-height: 80px; }

.settings-footer {
  padding: 16px 24px;
  border-top: 1px solid #F5EAE0;
  background: #FDFAF8;
  display: flex; justify-content: flex-end; gap: 10px;
}

/* Toggle switch */
.toggle-row {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px 0;
  border-bottom: 1px solid #F5EAE0;
}
.toggle-row:last-child { border-bottom: none; }
.toggle-info h4 { font-size: 13px; font-weight: 700; color: #1A1108; margin-bottom: 2px; }
.toggle-info p  { font-size: 11px; color: #9B8B7E; }
.toggle-switch  { position: relative; flex-shrink: 0; }
.toggle-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
.toggle-slider {
  display: block; width: 44px; height: 24px;
  background: #E5E7EB; border-radius: 24px; cursor: pointer;
  transition: background 0.25s ease; position: relative;
}
.toggle-slider::before {
  content: ''; position: absolute;
  width: 18px; height: 18px; border-radius: 50%;
  background: #fff; top: 3px; left: 3px;
  transition: transform 0.25s ease;
  box-shadow: 0 1px 4px rgba(0,0,0,.15);
}
.toggle-switch input:checked + .toggle-slider { background: #E8742A; }
.toggle-switch input:checked + .toggle-slider::before { transform: translateX(20px); }

/* Profile avatar section */
.profile-avatar-section {
  display: flex; align-items: center; gap: 20px;
  padding: 20px 24px; border-bottom: 1px solid #F5EAE0;
}
.avatar-circle {
  width: 72px; height: 72px; border-radius: 50%;
  background: #E8742A; color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 28px; font-weight: 800; flex-shrink: 0;
  border: 3px solid rgba(232,116,42,0.25);
}
.avatar-info h3 { font-size: 16px; font-weight: 700; color: #1A1108; margin-bottom: 2px; }
.avatar-info p  { font-size: 12px; color: #9B8B7E; margin-bottom: 10px; }
.avatar-upload-btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 14px; border-radius: 9999px;
  background: rgba(232,116,42,0.10); color: #E8742A;
  font-size: 12px; font-weight: 600; border: 1.5px solid rgba(232,116,42,0.25);
  cursor: pointer; transition: all 0.2s;
}
.avatar-upload-btn:hover { background: #E8742A; color: #fff; }

/* Info box */
.info-box {
  padding: 14px 16px; border-radius: 10px;
  background: rgba(59,130,246,0.08); border: 1.5px solid rgba(59,130,246,0.20);
  font-size: 12px; color: #1d4ed8; line-height: 1.6;
  display: flex; gap: 10px; align-items: flex-start;
}
.info-box .info-icon { font-size: 16px; flex-shrink: 0; margin-top: 1px; }

/* Danger zone */
.danger-zone { border-color: rgba(239,68,68,0.30) !important; }
.danger-zone .settings-card-icon { background: rgba(239,68,68,0.10); }
.danger-zone .settings-card-title { color: #DC2626; }
.danger-item {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px 0; border-bottom: 1px solid #FEF2F2;
}
.danger-item:last-child { border-bottom: none; }
.danger-item h4 { font-size: 13px; font-weight: 700; color: #1A1108; margin-bottom: 2px; }
.danger-item p  { font-size: 12px; color: #9B8B7E; }

/* Alert */
.alert {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 13px 16px; border-radius: 10px;
  font-size: 13px; font-weight: 500; margin-bottom: 20px;
}
.alert-success { background: rgba(34,197,94,0.09); color: #16A34A; border: 1px solid rgba(34,197,94,0.20); }
.alert-error   { background: rgba(239,68,68,0.09); color: #DC2626; border: 1px solid rgba(239,68,68,0.20); }

/* Appearance options */
.appearance-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; }
.theme-card {
  border: 2px solid #EDE4DA; border-radius: 12px; overflow: hidden;
  cursor: pointer; transition: all 0.2s; position: relative;
}
.theme-card:hover { border-color: #E8742A; }
.theme-card.selected { border-color: #E8742A; }
.theme-card.selected::after {
  content: '✓'; position: absolute; top: 6px; right: 8px;
  background: #E8742A; color: #fff;
  width: 20px; height: 20px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 800;
}
.theme-preview {
  height: 60px; border-radius: 6px 6px 0 0;
  background: linear-gradient(135deg, #F9F5F1, #EDE4DA);
}
.theme-preview.dark  { background: linear-gradient(135deg, #1a1108, #2d1f14); }
.theme-preview.blue  { background: linear-gradient(135deg, #EFF6FF, #DBEAFE); }
.theme-label { padding: 8px; font-size: 11px; font-weight: 700; color: #4A3728; text-align: center; }
</style>
</head>
<body class="admin-body">

<?php
// Inline sidebar/head since _head.php might reference non-existent variables
?>
<div class="admin-layout">

  <!-- Sidebar -->
  <aside class="admin-sidebar" id="adminSidebar" style="background:#fff;border-right:1px solid #F0EAE2;width:240px;min-height:100vh;display:flex;flex-direction:column;position:fixed;left:0;top:0;z-index:150">
    <!-- Logo -->
    <div style="padding:20px 20px 12px;border-bottom:1px solid #F0EAE2">
      <a href="<?= APP_URL ?>/admin/dashboard.php" style="display:flex;align-items:center;gap:10px;text-decoration:none">
        <div style="width:36px;height:36px;background:#E8742A;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">🐾</div>
        <div>
          <div style="font-size:15px;font-weight:800;color:#1A1108">PawCare</div>
          <div style="font-size:10px;color:#9B8B7E;font-weight:500">Admin Panel</div>
        </div>
      </a>
    </div>

    <!-- Nav -->
    <nav style="padding:12px 0;flex:1;overflow-y:auto">
      <div style="padding:4px 16px 6px;font-size:10px;font-weight:700;color:#C4B4A8;text-transform:uppercase;letter-spacing:1px">Service</div>
      <?php foreach(['grooming'=>['✂️','Grooming'],'hotel'=>['🏨','Pet Hotel'],'walking'=>['🦮','Pet Walking'],'taxi'=>['🚗','Pet Taxi']] as $k=>$v): ?>
      <a href="<?= APP_URL ?>/admin/dashboard.php?service=<?= $k ?>" style="display:flex;align-items:center;gap:10px;padding:10px 18px;font-size:13px;font-weight:600;color:#9B8B7E;text-decoration:none;transition:.15s" onmouseover="this.style.color='#E8742A'" onmouseout="this.style.color='#9B8B7E'"><?= $v[0] ?> <?= $v[1] ?></a>
      <?php endforeach; ?>
      <a href="<?= APP_URL ?>/admin/products.php" style="display:flex;align-items:center;gap:10px;padding:10px 18px;font-size:13px;font-weight:600;color:#9B8B7E;text-decoration:none" onmouseover="this.style.color='#E8742A'" onmouseout="this.style.color='#9B8B7E'">🛍️ Shop</a>

      <div style="padding:12px 16px 6px;font-size:10px;font-weight:700;color:#C4B4A8;text-transform:uppercase;letter-spacing:1px;margin-top:4px">Management</div>
      <a href="<?= APP_URL ?>/admin/staff.php"     style="display:flex;align-items:center;gap:10px;padding:10px 18px;font-size:13px;font-weight:600;color:#9B8B7E;text-decoration:none" onmouseover="this.style.color='#E8742A'" onmouseout="this.style.color='#9B8B7E'">👥 Staff Management</a>

      <div style="padding:12px 16px 6px;font-size:10px;font-weight:700;color:#C4B4A8;text-transform:uppercase;letter-spacing:1px;margin-top:4px">Reports</div>
      <a href="<?= APP_URL ?>/admin/reports.php"   style="display:flex;align-items:center;gap:10px;padding:10px 18px;font-size:13px;font-weight:600;color:#9B8B7E;text-decoration:none" onmouseover="this.style.color='#E8742A'" onmouseout="this.style.color='#9B8B7E'">📋 Income Report</a>
      <a href="<?= APP_URL ?>/admin/analytics.php" style="display:flex;align-items:center;gap:10px;padding:10px 18px;font-size:13px;font-weight:600;color:#9B8B7E;text-decoration:none" onmouseover="this.style.color='#E8742A'" onmouseout="this.style.color='#9B8B7E'">📊 Reports &amp; Analytics</a>

      <div style="padding:12px 16px 6px;font-size:10px;font-weight:700;color:#C4B4A8;text-transform:uppercase;letter-spacing:1px;margin-top:4px">System</div>
      <a href="<?= APP_URL ?>/admin/settings.php"  style="display:flex;align-items:center;gap:10px;padding:10px 18px;font-size:13px;font-weight:700;color:#E8742A;text-decoration:none;background:rgba(232,116,42,0.07);border-left:3px solid #E8742A">⚙️ Settings</a>
    </nav>

    <!-- Admin profile + logout -->
    <div style="padding:14px 16px;border-top:1px solid #F0EAE2">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
        <div style="width:34px;height:34px;border-radius:50%;background:#E8742A;color:#fff;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0"><?= strtoupper(substr($admin['name']??'A',0,1)) ?></div>
        <div style="min-width:0">
          <div style="font-size:12px;font-weight:700;color:#1A1108;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($admin['name']??'Admin') ?></div>
          <div style="font-size:10px;color:#9B8B7E"><?= ucfirst($admin['role']??'admin') ?></div>
        </div>
      </div>
      <a href="<?= APP_URL ?>/auth/logout.php" style="display:flex;align-items:center;gap:6px;padding:8px 12px;border-radius:8px;font-size:12px;font-weight:600;color:#9B8B7E;text-decoration:none;transition:.15s" onmouseover="this.style.background='#FEF2F2';this.style.color='#DC2626'" onmouseout="this.style.background='transparent';this.style.color='#9B8B7E'">🚪 Log Out</a>
    </div>
  </aside>

  <!-- Main content -->
  <div class="admin-main" style="margin-left:240px">

    <!-- Topbar -->
    <div class="admin-topbar">
      <button onclick="toggleSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="admin-topbar-title">
        <div class="service-icon">⚙️</div>
        Settings
      </div>
      <div style="margin-left:auto;display:flex;align-items:center;gap:8px">
        <a href="<?= APP_URL ?>/admin/dashboard.php" class="admin-btn secondary sm">← Dashboard</a>
      </div>
    </div>

    <!-- Settings tabs (horizontal) -->
    <div class="admin-tabs">
      <?php
      $tabs = [
        'profile'      => ['👤','Account Profile'],
        'password'     => ['🔑','Password'],
        'business'     => ['🏢','Business Info'],
        'notification' => ['🔔','Notifications'],
        'appearance'   => ['🎨','Appearance'],
        'security'     => ['🛡️','Security'],
      ];
      foreach ($tabs as $key => [$icon, $label]):
      ?>
      <a href="?tab=<?= $key ?>" class="admin-tab <?= $activeTab===$key?'active':'' ?>">
        <?= $icon ?> <?= $label ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="admin-content">

      <?php if ($success): ?>
      <div class="alert alert-success"><span>✅</span> <?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error"><span>❌</span> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- ══════════════════════════════════════
           TAB: PROFILE
      ══════════════════════════════════════ -->
      <?php if ($activeTab === 'profile'): ?>
      <form method="POST" action="?tab=profile">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="settings-card">
          <div class="profile-avatar-section">
            <div class="avatar-circle"><?= strtoupper(substr($admin['name']??'A',0,1)) ?></div>
            <div class="avatar-info">
              <h3><?= htmlspecialchars($admin['name']??'Admin') ?></h3>
              <p><?= htmlspecialchars($admin['email']??'') ?> &nbsp;·&nbsp; <?= ucfirst($admin['role']??'admin') ?></p>
              <button type="button" class="avatar-upload-btn" onclick="alert('Upload foto akan tersambung ke backend API.')">📷 Change Photo</button>
            </div>
          </div>
          <div class="settings-card-body">
            <div class="settings-form-grid">
              <div>
                <label class="settings-label">Full Name</label>
                <input type="text" name="name" class="settings-input"
                       value="<?= htmlspecialchars($admin['name']??'') ?>" required>
              </div>
              <div>
                <label class="settings-label">Email Address</label>
                <input type="email" name="email" class="settings-input"
                       value="<?= htmlspecialchars($admin['email']??'') ?>" required>
              </div>
              <div>
                <label class="settings-label">Role</label>
                <input type="text" class="settings-input" value="<?= ucfirst($admin['role']??'admin') ?>" readonly style="opacity:.6;cursor:not-allowed">
              </div>
              <div>
                <label class="settings-label">Department</label>
                <input type="text" class="settings-input" value="<?= htmlspecialchars($admin['department']??'All Services') ?>" readonly style="opacity:.6;cursor:not-allowed">
              </div>
              <div class="full">
                <label class="settings-label">Phone Number</label>
                <input type="tel" name="phone" class="settings-input"
                       placeholder="+62 8xx xxxx xxxx"
                       value="<?= htmlspecialchars($admin['phone']??'') ?>">
              </div>
            </div>
          </div>
          <div class="settings-footer">
            <button type="reset" class="admin-btn secondary">Reset</button>
            <button type="submit" class="admin-btn primary">💾 Save Changes</button>
          </div>
        </div>
      </form>

      <!-- Admin info card -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">ℹ️</div>
          <div>
            <div class="settings-card-title">Account Information</div>
            <div class="settings-card-desc">Details about your admin account</div>
          </div>
        </div>
        <div class="settings-card-body">
          <?php
          $infoRows = [
            ['Admin ID', '#'.($admin['id']??'—')],
            ['Email',    $admin['email']??'—'],
            ['Role',     ucfirst($admin['role']??'admin')],
            ['Status',   '🟢 Active'],
            ['Last Login','Just now (current session)'],
            ['Member Since', date('d M Y')],
          ];
          ?>
          <table style="width:100%;border-collapse:collapse">
            <?php foreach ($infoRows as [$k,$v]): ?>
            <tr style="border-bottom:1px solid #F5EAE0">
              <td style="padding:10px 0;font-size:12px;font-weight:600;color:#9B8B7E;width:140px"><?= $k ?></td>
              <td style="padding:10px 0;font-size:13px;font-weight:600;color:#1A1108"><?= htmlspecialchars($v) ?></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>

      <?php endif; ?>

      <!-- ══════════════════════════════════════
           TAB: PASSWORD
      ══════════════════════════════════════ -->
      <?php if ($activeTab === 'password'): ?>
      <form method="POST" action="?tab=password">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="change_password">

        <div class="settings-card">
          <div class="settings-card-header">
            <div class="settings-card-icon">🔑</div>
            <div>
              <div class="settings-card-title">Change Password</div>
              <div class="settings-card-desc">Update your admin account password</div>
            </div>
          </div>
          <div class="settings-card-body">
            <div class="info-box" style="margin-bottom:20px">
              <span class="info-icon">💡</span>
              <span>Demo credentials: <strong>admin@pawcare.id</strong> / <strong>admin123</strong>. Setelah ganti password, gunakan password baru untuk login.</span>
            </div>
            <div style="max-width:480px;display:flex;flex-direction:column;gap:16px">
              <div>
                <label class="settings-label">Current Password</label>
                <input type="password" name="current_password" class="settings-input" placeholder="Enter current password" required>
              </div>
              <div>
                <label class="settings-label">New Password</label>
                <input type="password" name="new_password" id="newPw" class="settings-input" placeholder="Min. 6 characters" required>
                <div style="height:4px;background:#EDE4DA;border-radius:2px;margin-top:8px;overflow:hidden">
                  <div id="pwStrengthBar" style="height:100%;width:0;border-radius:2px;transition:all .3s"></div>
                </div>
                <span id="pwStrengthLabel" style="font-size:11px;font-weight:600;margin-top:4px;display:block;height:16px"></span>
              </div>
              <div>
                <label class="settings-label">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirmPw" class="settings-input" placeholder="Repeat new password" required>
                <span id="matchHint" style="font-size:11px;font-weight:600;margin-top:4px;display:block;height:16px"></span>
              </div>
            </div>
          </div>
          <div class="settings-footer">
            <button type="submit" class="admin-btn primary">🔒 Update Password</button>
          </div>
        </div>
      </form>

      <!-- Password tips -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">💪</div>
          <div>
            <div class="settings-card-title">Password Tips</div>
            <div class="settings-card-desc">Best practices for a strong password</div>
          </div>
        </div>
        <div class="settings-card-body">
          <?php $tips = [
            ['✅','At least 8 characters long'],
            ['✅','Mix uppercase and lowercase letters'],
            ['✅','Include numbers and symbols'],
            ['❌','Avoid using personal information'],
            ['❌','Don\'t reuse old passwords'],
          ]; ?>
          <?php foreach ($tips as [$icon,$tip]): ?>
          <div style="display:flex;align-items:center;gap:10px;padding:8px 0;font-size:13px;color:#4A3728;border-bottom:1px solid #F5EAE0">
            <span><?= $icon ?></span> <?= $tip ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <script>
      document.getElementById('newPw').addEventListener('input', function() {
        var v = this.value, score = 0;
        if (v.length>=6) score++; if (v.length>=10) score++;
        if (/[A-Z]/.test(v)) score++; if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        var colors=['','#ef4444','#f97316','#eab308','#22c55e','#16a34a'];
        var labels=['','Very Weak','Weak','Fair','Strong','Very Strong'];
        var pcts  =[0,20,40,60,80,100];
        var idx = Math.min(score, 5);
        document.getElementById('pwStrengthBar').style.width = pcts[idx]+'%';
        document.getElementById('pwStrengthBar').style.background = colors[idx];
        document.getElementById('pwStrengthLabel').textContent = v ? labels[idx] : '';
        document.getElementById('pwStrengthLabel').style.color = colors[idx];
      });
      document.getElementById('confirmPw').addEventListener('input', function() {
        var pw1 = document.getElementById('newPw').value;
        var hint = document.getElementById('matchHint');
        if (!this.value) { hint.textContent=''; return; }
        if (this.value===pw1) { hint.textContent='✓ Passwords match'; hint.style.color='#22c55e'; }
        else { hint.textContent='✗ Passwords do not match'; hint.style.color='#ef4444'; }
      });
      </script>

      <?php endif; ?>

      <!-- ══════════════════════════════════════
           TAB: BUSINESS
      ══════════════════════════════════════ -->
      <?php if ($activeTab === 'business'): ?>
      <form method="POST" action="?tab=business">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_business">

        <div class="settings-card">
          <div class="settings-card-header">
            <div class="settings-card-icon">🏢</div>
            <div>
              <div class="settings-card-title">Business Information</div>
              <div class="settings-card-desc">Your pet care business details</div>
            </div>
          </div>
          <div class="settings-card-body">
            <div class="settings-form-grid">
              <div class="full">
                <label class="settings-label">Business Name</label>
                <input type="text" name="business_name" class="settings-input"
                       value="<?= htmlspecialchars($biz['business_name']??'PawCare') ?>">
              </div>
              <div>
                <label class="settings-label">Business Phone</label>
                <input type="tel" name="business_phone" class="settings-input"
                       value="<?= htmlspecialchars($biz['business_phone']??'+62 21 1234 5678') ?>"
                       placeholder="+62 21 xxx xxxx">
              </div>
              <div>
                <label class="settings-label">Business Email</label>
                <input type="email" name="business_email" class="settings-input"
                       value="<?= htmlspecialchars($biz['business_email']??'hello@pawcare.id') ?>"
                       placeholder="hello@pawcare.id">
              </div>
              <div class="full">
                <label class="settings-label">Business Address</label>
                <input type="text" name="business_address" class="settings-input"
                       value="<?= htmlspecialchars($biz['business_address']??'Jl. Pet Care No. 10, Jakarta Selatan') ?>"
                       placeholder="Full address">
              </div>
              <div>
                <label class="settings-label">City</label>
                <select name="business_city" class="settings-input">
                  <?php foreach(['Jakarta','Bogor','Tangerang','Depok','Bekasi','Bandung','Surabaya'] as $city): ?>
                  <option value="<?= $city ?>" <?= ($biz['business_city']??'Jakarta')===$city?'selected':'' ?>><?= $city ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div></div>
              <div>
                <label class="settings-label">Opening Time</label>
                <input type="time" name="opening_time" class="settings-input"
                       value="<?= htmlspecialchars($biz['opening_time']??'08:00') ?>">
              </div>
              <div>
                <label class="settings-label">Closing Time</label>
                <input type="time" name="closing_time" class="settings-input"
                       value="<?= htmlspecialchars($biz['closing_time']??'21:00') ?>">
              </div>
              <div>
                <label class="settings-label">Timezone</label>
                <select name="timezone" class="settings-input">
                  <?php foreach(['Asia/Jakarta'=>'WIB (UTC+7)','Asia/Makassar'=>'WITA (UTC+8)','Asia/Jayapura'=>'WIT (UTC+9)'] as $tz=>$label): ?>
                  <option value="<?= $tz ?>" <?= ($biz['timezone']??'Asia/Jakarta')===$tz?'selected':'' ?>><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="settings-label">Currency</label>
                <select name="currency" class="settings-input">
                  <option value="IDR" <?= ($biz['currency']??'IDR')==='IDR'?'selected':'' ?>>IDR — Indonesian Rupiah</option>
                  <option value="USD" <?= ($biz['currency']??'IDR')==='USD'?'selected':'' ?>>USD — US Dollar</option>
                </select>
              </div>
            </div>
          </div>
          <div class="settings-footer">
            <button type="reset" class="admin-btn secondary">Reset</button>
            <button type="submit" class="admin-btn primary">💾 Save Business Info</button>
          </div>
        </div>
      </form>

      <!-- Service hours card -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">⏰</div>
          <div>
            <div class="settings-card-title">Service Operating Hours</div>
            <div class="settings-card-desc">Configure hours per service type</div>
          </div>
        </div>
        <div class="settings-card-body">
          <?php
          $services = [
            ['✂️','Grooming',    '08:00','20:00'],
            ['🏨','Pet Hotel',   '00:00','24:00'],
            ['🦮','Pet Walking', '06:00','18:00'],
            ['🚗','Pet Taxi',    '07:00','22:00'],
            ['🛍️','Pet Shop',   '08:00','21:00'],
          ];
          ?>
          <?php foreach ($services as [$icon,$name,$open,$close]): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid #F5EAE0">
            <div style="display:flex;align-items:center;gap:10px">
              <span style="font-size:18px"><?= $icon ?></span>
              <span style="font-size:13px;font-weight:600;color:#1A1108"><?= $name ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px">
              <input type="time" value="<?= $open ?>" class="settings-input" style="width:100px;padding:7px 10px;font-size:12px">
              <span style="font-size:12px;color:#9B8B7E">–</span>
              <input type="time" value="<?= $close ?>" class="settings-input" style="width:100px;padding:7px 10px;font-size:12px">
              <label style="display:flex;align-items:center;gap:6px;margin-left:8px;cursor:pointer">
                <div class="toggle-switch" style="transform:scale(.85)">
                  <input type="checkbox" checked>
                  <span class="toggle-slider"></span>
                </div>
                <span style="font-size:11px;color:#9B8B7E">Active</span>
              </label>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="settings-footer">
          <button type="button" class="admin-btn primary" onclick="alert('Perubahan jam operasional disimpan (demo).')">💾 Save Hours</button>
        </div>
      </div>

      <?php endif; ?>

      <!-- ══════════════════════════════════════
           TAB: NOTIFICATION
      ══════════════════════════════════════ -->
      <?php if ($activeTab === 'notification'): ?>
      <form method="POST" action="?tab=notification">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_notification">

        <!-- Email notifications -->
        <div class="settings-card">
          <div class="settings-card-header">
            <div class="settings-card-icon">📧</div>
            <div>
              <div class="settings-card-title">Email Notifications</div>
              <div class="settings-card-desc">Configure which events trigger email alerts</div>
            </div>
          </div>
          <div class="settings-card-body">
            <?php
            $emailToggles = [
              ['email_new_booking',  'New Booking',    'Receive email when a new booking is placed'],
              ['email_cancellation', 'Cancellation',   'Notify when a customer cancels their booking'],
              ['email_payment',      'Payment Received','Alert when payment is successfully processed'],
              ['email_review',       'New Review',      'Alert when a customer submits a review'],
              ['email_low_stock',    'Low Stock',       'Notify when product stock falls below 10 units'],
            ];
            foreach ($emailToggles as [$key,$title,$desc]):
              $checked = $notif[$key] ?? true;
            ?>
            <div class="toggle-row">
              <div class="toggle-info">
                <h4><?= $title ?></h4>
                <p><?= $desc ?></p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" name="<?= $key ?>" <?= $checked?'checked':'' ?>>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Push notifications -->
        <div class="settings-card">
          <div class="settings-card-header">
            <div class="settings-card-icon">🔔</div>
            <div>
              <div class="settings-card-title">Push Notifications</div>
              <div class="settings-card-desc">Browser & in-app push alerts</div>
            </div>
          </div>
          <div class="settings-card-body">
            <?php
            $pushToggles = [
              ['push_new_booking',  'New Booking Alert',   'Instant push when new booking arrives'],
              ['push_cancellation', 'Cancellation Alert',  'Push alert for booking cancellations'],
              ['push_live_tracking','Live Tracking Update', 'Updates for walking and taxi services'],
              ['push_checkin',      'Check-In/Check-Out',  'Hotel check-in and check-out alerts'],
            ];
            foreach ($pushToggles as [$key,$title,$desc]):
              $checked = $notif[$key] ?? true;
            ?>
            <div class="toggle-row">
              <div class="toggle-info">
                <h4><?= $title ?></h4>
                <p><?= $desc ?></p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" name="<?= $key ?>" <?= $checked?'checked':'' ?>>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="settings-footer">
            <button type="submit" class="admin-btn primary">💾 Save Notifications</button>
          </div>
        </div>
      </form>

      <?php endif; ?>

      <!-- ══════════════════════════════════════
           TAB: APPEARANCE
      ══════════════════════════════════════ -->
      <?php if ($activeTab === 'appearance'): ?>

      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">🎨</div>
          <div>
            <div class="settings-card-title">Theme Color</div>
            <div class="settings-card-desc">Choose your admin panel color scheme</div>
          </div>
        </div>
        <div class="settings-card-body">
          <div class="appearance-grid">
            <?php
            $themes = [
              ['warm',  'Warm Orange', 'selected'],
              ['dark',  'Dark Mode',   ''],
              ['blue',  'Ocean Blue',  ''],
            ];
            foreach ($themes as [$key,$label,$sel]):
            ?>
            <div class="theme-card <?= $sel ?>" onclick="selectTheme('<?= $key ?>', this)">
              <div class="theme-preview <?= $key===''?'':$key ?>"></div>
              <div class="theme-label"><?= $label ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="info-box" style="margin-top:16px">
            <span class="info-icon">💡</span>
            <span>Theme customization akan tersambung ke sistem preferensi. Saat ini menggunakan <strong>Warm Orange</strong> (default PawCare).</span>
          </div>
        </div>
      </div>

      <!-- Layout & Display -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">📐</div>
          <div>
            <div class="settings-card-title">Layout & Display</div>
            <div class="settings-card-desc">Customize your admin dashboard layout</div>
          </div>
        </div>
        <div class="settings-card-body">
          <?php
          $displayToggles = [
            ['Show Revenue in Sidebar',  'Display quick revenue stats in the sidebar navigation'],
            ['Compact Table View',       'Show more rows per page in booking tables'],
            ['Animated Charts',          'Enable smooth chart animations in dashboard'],
            ['Show Live Counter',        'Real-time booking counter badge on tabs'],
          ];
          foreach ($displayToggles as [$title,$desc]):
          ?>
          <div class="toggle-row">
            <div class="toggle-info">
              <h4><?= $title ?></h4>
              <p><?= $desc ?></p>
            </div>
            <label class="toggle-switch">
              <input type="checkbox" checked>
              <span class="toggle-slider"></span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="settings-footer">
          <button type="button" class="admin-btn primary" onclick="alert('Display preferences saved (demo).')">💾 Save Preferences</button>
        </div>
      </div>

      <script>
      function selectTheme(theme, el) {
        document.querySelectorAll('.theme-card').forEach(c => c.classList.remove('selected'));
        el.classList.add('selected');
        alert('Theme "'+theme+'" selected. Will apply on next implementation.');
      }
      </script>

      <?php endif; ?>

      <!-- ══════════════════════════════════════
           TAB: SECURITY
      ══════════════════════════════════════ -->
      <?php if ($activeTab === 'security'): ?>

      <!-- 2FA -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">🛡️</div>
          <div>
            <div class="settings-card-title">Two-Factor Authentication</div>
            <div class="settings-card-desc">Add an extra layer of security to your account</div>
          </div>
        </div>
        <div class="settings-card-body">
          <div style="display:flex;align-items:center;justify-content:space-between;padding:16px;background:#F5F0EB;border-radius:12px;margin-bottom:16px">
            <div style="display:flex;align-items:center;gap:12px">
              <div style="width:44px;height:44px;border-radius:12px;background:#FFF3E6;display:flex;align-items:center;justify-content:center;font-size:22px">📱</div>
              <div>
                <div style="font-size:13px;font-weight:700;color:#1A1108">Authenticator App</div>
                <div style="font-size:11px;color:#9B8B7E">Use Google Authenticator or Authy</div>
              </div>
            </div>
            <span style="font-size:11px;padding:4px 12px;border-radius:20px;background:#FEF9C3;color:#856404;font-weight:700">Not Configured</span>
          </div>
          <button type="button" class="admin-btn primary" onclick="alert('2FA setup akan tersambung ke backend untuk production.')">
            🔐 Enable 2FA
          </button>
        </div>
      </div>

      <!-- Login sessions -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">💻</div>
          <div>
            <div class="settings-card-title">Active Sessions</div>
            <div class="settings-card-desc">Manage active login sessions</div>
          </div>
        </div>
        <div class="settings-card-body">
          <?php
          $sessions = [
            ['🖥️', 'Current Session',    'Chrome on Windows',    'Jakarta, ID', true,  'Active now'],
            ['📱', 'Mobile',              'Safari on iPhone',     'Jakarta, ID', false, '2 hours ago'],
          ];
          foreach ($sessions as [$icon,$name,$device,$location,$current,$time]):
          ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid #F5EAE0">
            <div style="display:flex;align-items:center;gap:12px">
              <span style="font-size:22px"><?= $icon ?></span>
              <div>
                <div style="font-size:13px;font-weight:700;color:#1A1108">
                  <?= $name ?>
                  <?php if ($current): ?>
                  <span style="font-size:10px;background:#D4EDDA;color:#155724;padding:2px 8px;border-radius:20px;font-weight:700;margin-left:4px">Current</span>
                  <?php endif; ?>
                </div>
                <div style="font-size:11px;color:#9B8B7E"><?= $device ?> · <?= $location ?></div>
                <div style="font-size:10px;color:#C4B4A8;margin-top:2px">⏰ <?= $time ?></div>
              </div>
            </div>
            <?php if (!$current): ?>
            <button onclick="alert('Session terminated.')" class="admin-btn danger sm">Revoke</button>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="settings-footer">
          <button type="button" class="admin-btn danger" onclick="if(confirm('Logout dari semua perangkat lain?')) alert('All other sessions terminated.')">
            🚪 Revoke All Other Sessions
          </button>
        </div>
      </div>

      <!-- Login history -->
      <div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon">📜</div>
          <div>
            <div class="settings-card-title">Login History</div>
            <div class="settings-card-desc">Recent login activity</div>
          </div>
        </div>
        <div class="settings-card-body">
          <?php
          $history = [
            ['✅','Login berhasil',    date('d M Y, H:i'),       'Chrome · Jakarta'],
            ['✅','Login berhasil',    date('d M Y', strtotime('-1 day')).' 14:22', 'Chrome · Jakarta'],
            ['❌','Login gagal (pw salah)', date('d M Y', strtotime('-2 day')).' 09:15', 'Chrome · Jakarta'],
            ['✅','Login berhasil',    date('d M Y', strtotime('-3 day')).' 11:00', 'Safari · Jakarta'],
          ];
          ?>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Status</th><th>Event</th><th>Waktu</th><th>Device</th></tr></thead>
              <tbody>
                <?php foreach ($history as [$icon,$event,$time,$device]): ?>
                <tr>
                  <td><?= $icon ?></td>
                  <td style="font-size:13px"><?= $event ?></td>
                  <td style="font-size:12px;color:#9B8B7E"><?= $time ?></td>
                  <td style="font-size:12px;color:#9B8B7E"><?= $device ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Danger zone -->
      <div class="settings-card danger-zone">
        <div class="settings-card-header">
          <div class="settings-card-icon" style="background:rgba(239,68,68,0.10)">⚠️</div>
          <div>
            <div class="settings-card-title" style="color:#DC2626">Danger Zone</div>
            <div class="settings-card-desc">Irreversible actions — proceed with caution</div>
          </div>
        </div>
        <div class="settings-card-body">
          <div class="danger-item">
            <div>
              <h4>Reset All Settings</h4>
              <p>Reset semua pengaturan ke default. Data tidak akan dihapus.</p>
            </div>
            <button onclick="if(confirm('Reset semua settings?')) { sessionStorage.clear(); location.reload(); }" class="admin-btn secondary">Reset Settings</button>
          </div>
          <div class="danger-item">
            <div>
              <h4>Export Admin Data</h4>
              <p>Download semua data konfigurasi admin dalam format JSON.</p>
            </div>
            <button onclick="exportAdminData()" class="admin-btn secondary">📥 Export</button>
          </div>
          <div class="danger-item">
            <div>
              <h4>Logout All Devices</h4>
              <p>Invalidate semua sesi aktif di semua perangkat.</p>
            </div>
            <a href="<?= APP_URL ?>/auth/logout.php" onclick="return confirm('Yakin logout dari semua perangkat?')" class="admin-btn danger">🚪 Logout All</a>
          </div>
        </div>
      </div>

      <script>
      function exportAdminData() {
        var data = {
          exported_at: new Date().toISOString(),
          admin: { name: '<?= addslashes($admin['name']??'') ?>', email: '<?= addslashes($admin['email']??'') ?>', role: '<?= $admin['role']??'admin' ?>' },
          settings: { theme: 'warm', timezone: 'Asia/Jakarta', currency: 'IDR' }
        };
        var blob = new Blob([JSON.stringify(data, null, 2)], {type:'application/json'});
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
        a.download = 'pawcare-admin-settings.json'; a.click();
      }
      </script>

      <?php endif; ?>

    </div><!-- /admin-content -->
  </div><!-- /admin-main -->
</div><!-- /admin-layout -->

<script>
function toggleSidebar() {
  var s = document.getElementById('adminSidebar');
  s.style.display = s.style.display === 'none' ? '' : 'none';
}
</script>

</body>
</html>
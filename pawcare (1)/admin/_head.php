<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Admin — PawCare') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
</head>
<body class="admin-body">
<div class="admin-layout">

<?php
/* ── Sidebar ── */
$admin   = $admin ?? getCurrentAdmin();
$section = $activeSection ?? '';
$menuGroups = [
  'SERVICE' => [
    ['key'=>'grooming','label'=>'Grooming',    'icon'=>'✂️',  'href'=>APP_URL.'/admin/dashboard.php?service=grooming'],
    ['key'=>'hotel',   'label'=>'Pet Hotel',   'icon'=>'🏨',  'href'=>APP_URL.'/admin/dashboard.php?service=hotel'],
    ['key'=>'walking', 'label'=>'Pet Walking', 'icon'=>'🦮',  'href'=>APP_URL.'/admin/dashboard.php?service=walking'],
    ['key'=>'taxi',    'label'=>'Pet Taxi',    'icon'=>'🚗',  'href'=>APP_URL.'/admin/dashboard.php?service=taxi'],
    ['key'=>'shop',    'label'=>'Shop',        'icon'=>'🛍️', 'href'=>APP_URL.'/admin/products.php'],
  ],
  'MANAGEMENT' => [
    ['key'=>'staff','label'=>'Staff Management','icon'=>'👥','href'=>APP_URL.'/admin/staff.php'],
  ],
  'REPORTS & FINANCE' => [
    ['key'=>'income',   'label'=>'Income Report',      'icon'=>'📋','href'=>APP_URL.'/admin/reports.php'],
    ['key'=>'analytics','label'=>'Reports & Analytics','icon'=>'📊','href'=>APP_URL.'/admin/analytics.php'],
  ],
  'SYSTEM' => [
    ['key'=>'settings','label'=>'Settings','icon'=>'⚙️','href'=>APP_URL.'/admin/settings.php'],
  ],
];
?>
<aside class="admin-sidebar" id="adminSidebar">
  <div style="padding:20px 16px 14px;border-bottom:1px solid #F5EAE0;display:flex;align-items:center;gap:10px">
    <div style="width:36px;height:36px;background:#E8742A;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0">🐾</div>
    <div><div style="font-size:15px;font-weight:800;color:#1A1108;line-height:1">PawCare</div><div style="font-size:9px;color:#9B8B7E;text-transform:uppercase;letter-spacing:.8px">Admin Panel</div></div>
  </div>
  <nav style="flex:1;padding:8px 0;overflow-y:auto">
    <?php foreach($menuGroups as $grp=>$items): ?>
    <p style="font-size:9px;font-weight:700;color:#C4B4A8;text-transform:uppercase;letter-spacing:1px;padding:12px 16px 4px"><?=$grp?></p>
    <?php foreach($items as $item): $active=($section===$item['key']); ?>
    <a href="<?=htmlspecialchars($item['href'])?>" style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;color:<?=$active?'#E8742A':'#6B5B4E'?>;font-size:13px;font-weight:<?=$active?'700':'500'?>;background:<?=$active?'#FFF0E6':'transparent'?>;border-left:3px solid <?=$active?'#E8742A':'transparent'?>;transition:.15s">
      <span style="font-size:15px;width:20px;text-align:center"><?=$item['icon']?></span>
      <span style="flex:1"><?=htmlspecialchars($item['label'])?></span>
    </a>
    <?php endforeach; endforeach; ?>
  </nav>
  <div style="padding:14px 16px;border-top:1px solid #F5EAE0">
    <a href="<?=APP_URL?>/auth/logout.php?role=admin" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px;border-radius:10px;border:1.5px solid #FDDCCC;color:#E8742A;text-decoration:none;font-size:13px;font-weight:600;transition:.2s" onmouseover="this.style.background='#FFF0E6'" onmouseout="this.style.background='transparent'">↩ Log Out</a>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:199"></div>
<div class="admin-main">
<script>
function openSidebar(){document.getElementById('adminSidebar').style.transform='translateX(0)';document.getElementById('sidebarOverlay').style.display='block';}
function closeSidebar(){document.getElementById('adminSidebar').style.transform='';document.getElementById('sidebarOverlay').style.display='none';}
</script>
<style>
@media(max-width:900px){
  .admin-sidebar{position:fixed;left:0;top:0;bottom:0;z-index:200;transform:translateX(-100%);transition:transform .3s;width:240px;display:flex;flex-direction:column;}
  .admin-main{margin-left:0!important}
}
.admin-sidebar{display:flex;flex-direction:column;min-height:100vh;background:#fff;border-right:1px solid #F5EAE0;box-shadow:2px 0 12px rgba(0,0,0,.05)}
</style>
<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();
$admin   = getCurrentAdmin();
$overall = $ADMIN_STATS['overall'] ?? [];

$pageTitle     = 'Reports & Analytics — PawCare Admin';
$activeSection = 'analytics';
include __DIR__.'/_head.php';
?>

<div class="admin-topbar">
  <button onclick="openSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="admin-topbar-title">📊 Reports & Analytics</div>
  <a href="<?= APP_URL ?>/admin/reports.php" class="admin-btn secondary sm" style="margin-left:auto">Income Report</a>
</div>

<div class="admin-content">

  <!-- KPI cards -->
  <div class="admin-stats-row">
    <div class="admin-stat-card">
      <div class="stat-icon blue">👥</div>
      <div class="stat-value"><?= number_format($overall['total_customers']??1432) ?></div>
      <div class="stat-label">Total Customers</div>
    </div>
    <div class="admin-stat-card">
      <div class="stat-icon orange">⭐</div>
      <div class="stat-value"><?= number_format($overall['avg_rating']??4.8, 1) ?></div>
      <div class="stat-label">Avg Rating</div>
      <span style="font-size:10px;color:#9B8B7E">Based on <?= number_format($overall['transactions']??342) ?> reviews</span>
    </div>
    <div class="admin-stat-card">
      <div class="stat-icon green">💰</div>
      <div class="stat-value" style="font-size:14px"><?= formatRupiah((int)($overall['total_income']??78700000)) ?></div>
      <div class="stat-label">Service Revenue</div>
    </div>
  </div>

  <div class="admin-grid-2">

    <!-- Service popularity -->
    <div class="admin-card">
      <div class="admin-card-header">
        <div class="admin-card-title">🎯 Service Popularity</div>
      </div>
      <?php
      $popularity = [
        ['name'=>'Grooming',    'pct'=>45,'color'=>'#E8742A'],
        ['name'=>'Pet Walking', 'pct'=>25,'color'=>'#F5A623'],
        ['name'=>'Pet Taxi',    'pct'=>10,'color'=>'#3B82F6'],
        ['name'=>'Pet Hotel',   'pct'=>10,'color'=>'#8B5CF6'],
        ['name'=>'Pet Shop',    'pct'=>10,'color'=>'#22C55E'],
      ];
      foreach ($popularity as $s): ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;margin-bottom:5px">
          <span style="font-size:13px;font-weight:600;color:#1A1108"><?= $s['name'] ?></span>
          <span style="font-size:13px;font-weight:700;color:<?= $s['color'] ?>"><?= $s['pct'] ?>%</span>
        </div>
        <div style="height:8px;background:#F5EAE0;border-radius:4px;overflow:hidden">
          <div style="height:100%;width:<?= $s['pct'] ?>%;background:<?= $s['color'] ?>;border-radius:4px;transition:width .5s"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Efficiency summary -->
    <div class="admin-card">
      <div class="admin-card-header">
        <div class="admin-card-title">⚙️ Efficiency Summary</div>
      </div>

      <div style="padding:16px;border-radius:14px;background:#FFF8EC;border:1.5px solid #F5EAE0;margin-bottom:12px">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
          <span style="font-size:20px">👥</span>
          <span style="font-size:13px;font-weight:600;color:#1A1108">Staff Utilization</span>
          <span style="margin-left:auto;font-size:22px;font-weight:900;color:#E8742A">85%</span>
        </div>
        <div style="height:8px;background:#F5EAE0;border-radius:4px;overflow:hidden">
          <div style="height:100%;width:85%;background:linear-gradient(90deg,#E8742A,#F5A623);border-radius:4px"></div>
        </div>
        <p style="font-size:11px;color:#9B8B7E;margin-top:6px">Staff efficiently managing current booking load.</p>
      </div>

      <div style="padding:16px;border-radius:14px;background:#F0FDF4;border:1.5px solid #BBF7D0">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
          <span style="font-size:20px">📉</span>
          <span style="font-size:13px;font-weight:600;color:#1A1108">Cancellation Rate</span>
          <span style="margin-left:auto;font-size:22px;font-weight:900;color:#16A34A">4.2%</span>
        </div>
        <div style="height:8px;background:#BBF7D0;border-radius:4px;overflow:hidden">
          <div style="height:100%;width:4.2%;background:#22C55E;border-radius:4px"></div>
        </div>
        <p style="font-size:11px;color:#16A34A;margin-top:6px">Cancellations down 1.5% vs previous quarter. ✓</p>
      </div>
    </div>
  </div>

  <!-- Customer growth -->
  <div class="admin-card">
    <div class="admin-card-header">
      <div class="admin-card-title">📈 Customer Growth</div>
      <span style="font-size:11px;color:#9B8B7E">Jan – Jul <?= date('Y') ?></span>
    </div>
    <?php
    $cGrowth = [420, 580, 610, 720, 890, 1100, 1432];
    $cMax    = max($cGrowth);
    $cLabels = ['Jan','Feb','Mar','Apr','May','Jun','Jul'];
    ?>
    <div style="display:flex;align-items:flex-end;gap:8px;height:100px;margin-top:12px">
      <?php foreach ($cGrowth as $i=>$v): $h=max(4,round(($v/$cMax)*88)); ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px">
        <div style="width:100%;height:<?= $h ?>px;background:<?= $i===count($cGrowth)-1?'#E8742A':'#F5EAE0' ?>;border-radius:4px 4px 0 0"></div>
        <span style="font-size:9px;color:#9B8B7E;font-weight:600"><?= $cLabels[$i] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>
<?php include __DIR__.'/_foot.php'; ?>
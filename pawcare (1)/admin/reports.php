<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();
$admin   = getCurrentAdmin();
$overall = $ADMIN_STATS['overall'] ?? [];
$stats   = $ADMIN_STATS;
$chart   = $INCOME_CHART_DATA;

$pageTitle     = 'Income Report — PawCare Admin';
$activeSection = 'income';
include __DIR__.'/_head.php';
?>

<div class="admin-topbar">
  <button onclick="openSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="admin-topbar-title">📋 Income Report</div>
  <button onclick="window.print()" class="admin-btn secondary sm" style="margin-left:auto">🖨️ Print</button>
</div>

<div class="admin-content">

  <!-- Summary stats -->
  <div class="admin-stats-row">
    <div class="admin-stat-card">
      <div class="stat-icon orange">💰</div>
      <div class="stat-value" style="font-size:16px"><?= formatRupiah((int)($overall['total_income']??0)) ?></div>
      <div class="stat-label">Total Income</div>
      <span style="font-size:10px;color:#22C55E;font-weight:600">▲ +13.2%</span>
    </div>
    <div class="admin-stat-card">
      <div class="stat-icon blue">📅</div>
      <div class="stat-value" style="font-size:15px"><?= formatRupiah((int)($overall['avg_daily_income']??0)) ?></div>
      <div class="stat-label">Avg Daily Income</div>
    </div>
    <div class="admin-stat-card">
      <div class="stat-icon green">🔄</div>
      <div class="stat-value"><?= number_format($overall['transactions']??342) ?></div>
      <div class="stat-label">Transactions</div>
    </div>
    <div class="admin-stat-card">
      <div class="stat-icon red">↩️</div>
      <div class="stat-value" style="font-size:15px"><?= formatRupiah((int)($overall['refunds']??0)) ?></div>
      <div class="stat-label">Refunds</div>
    </div>
  </div>

  <!-- Revenue trend chart -->
  <div class="admin-card" style="margin-bottom:16px">
    <div class="admin-card-header">
      <div class="admin-card-title">📈 Revenue Trend</div>
      <span style="font-size:11px;color:#9B8B7E">Jan – Jul <?= date('Y') ?></span>
    </div>
    <?php
      $chartData = $chart['data']   ?? [32000000,45000000,38000000,52000000,61000000,55000000,78700000];
      $labels    = $chart['labels'] ?? ['Jan','Feb','Mar','Apr','May','Jun','Jul'];
      $maxVal    = max($chartData) ?: 1;
    ?>
    <div style="font-size:22px;font-weight:800;color:#1A1108;margin-bottom:4px"><?= formatRupiah(end($chartData)) ?></div>
    <div style="font-size:12px;color:#22C55E;font-weight:600;margin-bottom:20px">▲ Peak this month</div>
    <!-- Bar chart -->
    <div style="display:flex;align-items:flex-end;gap:8px;height:160px">
      <?php foreach ($chartData as $i => $v): $h = max(4, round(($v/$maxVal)*140)); ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:5px">
        <span style="font-size:9px;color:#9B8B7E;font-weight:600;writing-mode:vertical-rl;transform:rotate(180deg)">
          <?= 'Rp'.round($v/1000000).'M' ?>
        </span>
        <div style="width:100%;height:<?= $h ?>px;background:<?= $i===count($chartData)-1?'linear-gradient(180deg,#E8742A,#F5A623)':'linear-gradient(180deg,#F5A623,#FFDCA0)' ?>;border-radius:6px 6px 0 0;min-height:4px"></div>
        <span style="font-size:10px;color:#9B8B7E;font-weight:600"><?= $labels[$i] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Service performance breakdown -->
  <div class="admin-card">
    <div class="admin-card-header">
      <div class="admin-card-title">🗂️ Service Performance Breakdown</div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px">
      <?php
      $svcBreakdown = [
        ['icon'=>'✂️','name'=>'Grooming','rev'=>$stats['grooming']['total_revenue']??50300000,'pct'=>42,'bookings'=>142,'top'=>'Premium Bath'],
        ['icon'=>'🏨','name'=>'Pet Hotel','rev'=>$stats['hotel']['total_revenue']??37850000,'pct'=>33,'stays'=>85,'avg_stay'=>'2.4 days'],
        ['icon'=>'🦮','name'=>'Pet Walking','rev'=>$stats['walking']['total_revenue']??18900000,'pct'=>17,'walks'=>95,'avg_price'=>30000],
        ['icon'=>'🚗','name'=>'Pet Taxi','rev'=>$stats['taxi']['total_revenue']??18750000,'pct'=>8,'trips'=>20,'avg_trip'=>25000],
      ];
      foreach ($svcBreakdown as $sv): ?>
      <div style="padding:16px;border-radius:14px;border:1.5px solid #F5EAE0;background:#FDFAF8">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
          <span style="font-size:22px"><?= $sv['icon'] ?></span>
          <div>
            <div style="font-size:13px;font-weight:700;color:#1A1108"><?= $sv['name'] ?></div>
            <div style="font-size:10px;color:#9B8B7E"><?= $sv['pct'] ?>% of revenue</div>
          </div>
          <div style="margin-left:auto;font-size:13px;font-weight:800;color:#E8742A"><?= formatRupiah($sv['rev']) ?></div>
        </div>
        <!-- Progress bar -->
        <div style="height:6px;background:#F5EAE0;border-radius:4px;overflow:hidden">
          <div style="height:100%;width:<?= $sv['pct'] ?>%;background:linear-gradient(90deg,#E8742A,#F5A623);border-radius:4px"></div>
        </div>
        <div style="font-size:11px;color:#9B8B7E;margin-top:8px">
          <?php if (isset($sv['bookings'])): ?><?= $sv['bookings'] ?> bookings · Top: <?= $sv['top'] ?><?php endif; ?>
          <?php if (isset($sv['stays'])): ?><?= $sv['stays'] ?> stays · Avg stay: <?= $sv['avg_stay'] ?><?php endif; ?>
          <?php if (isset($sv['walks'])): ?><?= $sv['walks'] ?> walks · Avg: <?= formatRupiah($sv['avg_price']) ?><?php endif; ?>
          <?php if (isset($sv['trips'])): ?><?= $sv['trips'] ?> trips · Avg: <?= formatRupiah($sv['avg_trip']) ?><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>
<?php include __DIR__.'/_foot.php'; ?>
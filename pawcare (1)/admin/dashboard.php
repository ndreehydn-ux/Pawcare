<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();

$service  = getParam('service', 'grooming');
$validSvc = ['grooming','hotel','walking','taxi'];
if (!in_array($service, $validSvc)) $service = 'grooming';

$admin    = getCurrentAdmin();
$svcNames = ['grooming'=>'Grooming','hotel'=>'Pet Hotel','walking'=>'Pet Walking','taxi'=>'Pet Taxi'];
$svcIcons = ['grooming'=>'✂️','hotel'=>'🏨','walking'=>'🦮','taxi'=>'🚗'];

// ── Real stats from DB ──
$totalOrders = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type=?", [$service]);
$inProgress  = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type=? AND status IN('in_progress','walking','checked_in','on_trip','bathing','drying','styling')", [$service]);
$completed   = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type=? AND status='completed'", [$service]);
$cancelled   = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type=? AND status='cancelled'", [$service]);
$revRow      = dbRow("SELECT COALESCE(SUM(total_amount),0) AS r FROM bookings WHERE service_type=? AND payment_status='paid'", [$service]);
$revenue     = (int)($revRow['r'] ?? 0);

// Hotel-specific
$occupiedRooms  = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='hotel' AND status IN('confirmed','checked_in') AND check_in<=CURDATE() AND check_out>=CURDATE()");
$totalRooms     = dbCount("SELECT COUNT(*) FROM hotel_rooms WHERE status='available'") ?: 30;
$arrivalsToday  = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='hotel' AND check_in=CURDATE()");
$departuresToday= dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='hotel' AND check_out=CURDATE()");

// Walking-specific
$liveWalks = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='walking' AND status='walking'");

// Taxi-specific
$liveRides     = dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='taxi' AND status='on_trip'");
$scheduledToday= dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='taxi' AND booking_date=CURDATE()");
$driversOnline = dbCount("SELECT COUNT(*) FROM staff WHERE department='taxi' AND status='available'");

// Recent bookings
$recent = dbRows("SELECT b.*, u.name AS cname, s.name AS sname FROM bookings b
  LEFT JOIN users u ON b.user_id=u.id
  LEFT JOIN staff s ON b.staff_id=s.id
  WHERE b.service_type=?
  ORDER BY b.created_at DESC LIMIT 8", [$service]);

// Top staff
$topStaff = dbRows("SELECT s.*, COUNT(b.id) AS jobs FROM staff s
  LEFT JOIN bookings b ON b.staff_id=s.id AND b.status='completed'
  WHERE s.department=?
  GROUP BY s.id ORDER BY s.rating DESC, jobs DESC LIMIT 5", [$service]);

// Chart (7 months)
$chartData=[];$chartLabels=[];
for($i=6;$i>=0;$i--){
  $m=date('Y-m',strtotime("-$i months"));
  $r=dbRow("SELECT COALESCE(SUM(total_amount),0) AS v FROM bookings WHERE service_type=? AND payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?",[$service,$m]);
  $chartData[]=(int)($r['v']??0);
  $chartLabels[]=date('M',strtotime($m.'-01'));
}
$maxChart=max($chartData)?:1;

// ── Tabs per service ──
$tabs = match($service) {
  'grooming' => ['overview'=>'Overview','orders'=>'Orders','queue'=>'Grooming Queue','performance'=>'Groomer Performance'],
  'hotel'    => ['overview'=>'Overview','reservations'=>'Reservations','rooms'=>'Room Management','checkinout'=>'Check In/Out'],
  'walking'  => ['overview'=>'Overview','tracking'=>'Live Tracking','orders'=>'Walk Orders','walkers'=>'Walker Management'],
  'taxi'     => ['overview'=>'Overview','orders'=>'Taxi Orders','tracking'=>'Live Tracking','drivers'=>'Driver Management'],
  default    => ['overview'=>'Overview'],
};
$activeTab = getParam('tab','overview');
if (!array_key_exists($activeTab, $tabs)) $activeTab = 'overview';

$pageTitle     = $svcNames[$service].' Dashboard — PawCare Admin';
$activeSection = $service;
include __DIR__.'/_head.php';
?>

<!-- Topbar -->
<div class="admin-topbar">
  <button onclick="openSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="admin-topbar-title">
    <div class="service-icon"><?= $svcIcons[$service] ?></div>
    <?= $svcNames[$service] ?>
  </div>
  <div style="margin-left:auto;display:flex;align-items:center;gap:10px">
    <span style="font-size:12px;color:#9B8B7E">Hi, <strong style="color:#1A1108"><?= htmlspecialchars($admin['name']??'Admin') ?></strong></span>
    <div style="width:34px;height:34px;border-radius:50%;background:#E8742A;color:#fff;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center"><?= strtoupper(substr($admin['name']??'A',0,1)) ?></div>
  </div>
</div>

<!-- Tabs -->
<div class="admin-tabs">
  <?php foreach($tabs as $k=>$l): ?>
  <a href="?service=<?=$service?>&tab=<?=$k?>" class="admin-tab <?= $activeTab===$k?'active':'' ?>"><?=$l?></a>
  <?php endforeach; ?>
</div>

<div class="admin-content">

<?php if ($activeTab === 'overview'): ?>
<!-- ══ OVERVIEW ════════════════════════════════════════════════ -->

<!-- Stats -->
<div class="admin-stats-row">
<?php if ($service === 'hotel'): ?>
  <div class="admin-stat-card"><div class="stat-icon orange">🏠</div><div class="stat-value"><?=$occupiedRooms?>/<?=$totalRooms?></div><div class="stat-label">Occupied Rooms</div></div>
  <div class="admin-stat-card"><div class="stat-icon blue">✈️</div><div class="stat-value"><?=$arrivalsToday?></div><div class="stat-label">Arrivals Today</div></div>
  <div class="admin-stat-card"><div class="stat-icon green">🚪</div><div class="stat-value"><?=$departuresToday?></div><div class="stat-label">Departures Today</div></div>
  <div class="admin-stat-card"><div class="stat-icon purple">📊</div><div class="stat-value"><?= $totalRooms>0?round($occupiedRooms/$totalRooms*100):0 ?>%</div><div class="stat-label">Occupancy Rate</div></div>
<?php elseif ($service === 'walking'): ?>
  <div class="admin-stat-card"><div class="stat-icon orange">📋</div><div class="stat-value"><?=number_format($totalOrders)?></div><div class="stat-label">Total Orders</div></div>
  <div class="admin-stat-card"><div class="stat-icon blue">🦮</div><div class="stat-value"><?=number_format($liveWalks)?></div><div class="stat-label">Live Walks</div></div>
  <div class="admin-stat-card"><div class="stat-icon green">✅</div><div class="stat-value"><?=number_format($completed)?></div><div class="stat-label">Completed</div></div>
  <div class="admin-stat-card"><div class="stat-icon red">❌</div><div class="stat-value"><?=number_format($cancelled)?></div><div class="stat-label">Cancelled</div></div>
<?php elseif ($service === 'taxi'): ?>
  <div class="admin-stat-card"><div class="stat-icon orange">📋</div><div class="stat-value"><?=number_format($totalOrders)?></div><div class="stat-label">Total Orders</div></div>
  <div class="admin-stat-card"><div class="stat-icon blue">🚗</div><div class="stat-value"><?=number_format($liveRides)?></div><div class="stat-label">On The Way</div></div>
  <div class="admin-stat-card"><div class="stat-icon green">✅</div><div class="stat-value"><?=number_format($completed)?></div><div class="stat-label">Completed</div></div>
  <div class="admin-stat-card"><div class="stat-icon red">❌</div><div class="stat-value"><?=number_format($cancelled)?></div><div class="stat-label">Cancelled</div></div>
<?php else: ?>
  <div class="admin-stat-card"><div class="stat-icon orange">📋</div><div class="stat-value"><?=number_format($totalOrders)?></div><div class="stat-label">Total Orders</div></div>
  <div class="admin-stat-card"><div class="stat-icon blue">⚡</div><div class="stat-value"><?=number_format($inProgress)?></div><div class="stat-label">In Progress</div></div>
  <div class="admin-stat-card"><div class="stat-icon green">✅</div><div class="stat-value"><?=number_format($completed)?></div><div class="stat-label">Completed</div></div>
  <div class="admin-stat-card"><div class="stat-icon red">❌</div><div class="stat-value"><?=number_format($cancelled)?></div><div class="stat-label">Cancelled</div></div>
<?php endif; ?>
  <div class="admin-stat-card"><div class="stat-icon purple">💰</div><div class="stat-value" style="font-size:15px"><?=formatRupiah($revenue)?></div><div class="stat-label">Total Income</div></div>
</div>

<div class="admin-grid-2">
  <!-- Revenue Chart -->
  <div class="admin-card">
    <div class="admin-card-header"><div class="admin-card-title">📈 Income Overview</div><span style="font-size:11px;color:#9B8B7E">This Month</span></div>
    <div style="font-size:20px;font-weight:800;color:#1A1108;margin-bottom:16px"><?=formatRupiah($revenue)?></div>
    <div style="display:flex;align-items:flex-end;gap:6px;height:100px">
      <?php foreach($chartData as $i=>$v): $h=max(4,round(($v/$maxChart)*88)); ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px">
        <div style="width:100%;height:<?=$h?>px;background:<?=$i===count($chartData)-1?'linear-gradient(180deg,#E8742A,#F5A623)':'linear-gradient(180deg,#F5EAE0,#EDE4DA)'?>;border-radius:4px 4px 0 0;min-height:4px"></div>
        <span style="font-size:9px;color:#9B8B7E;font-weight:500"><?=$chartLabels[$i]?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Top Staff -->
  <div class="admin-card">
    <div class="admin-card-header"><div class="admin-card-title">🏆 Top <?= $service==='taxi'?'Drivers':($service==='walking'?'Walkers':($service==='hotel'?'Staff':'Groomers')) ?></div><a href="<?=APP_URL?>/admin/staff.php" class="admin-card-action">View All →</a></div>
    <div style="display:flex;flex-direction:column;gap:8px">
      <?php foreach($topStaff as $i=>$s): ?>
      <div style="display:flex;align-items:center;gap:10px;padding:8px;border-radius:10px;background:#F9F5F0">
        <div style="width:24px;height:24px;border-radius:6px;background:<?=$i===0?'#FEF9C3':($i===1?'#F1F5F9':'#FFF7ED')?>;color:<?=$i===0?'#CA8A04':($i===1?'#64748B':'#C2410C')?>;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0"><?=$i+1?></div>
        <img src="<?=APP_URL?>/<?=htmlspecialchars($s['photo']??'')?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0" onerror="this.src='https://ui-avatars.com/api/?name=<?=urlencode($s['name'])?>&background=E8742A&color=fff&size=32'">
        <div style="flex:1;min-width:0"><div style="font-size:12px;font-weight:700;color:#1A1108;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><?=htmlspecialchars($s['name'])?></div><div style="font-size:10px;color:#9B8B7E"><?=$s['jobs']?> jobs</div></div>
        <div style="font-size:12px;color:#F5A623;font-weight:700">★ <?=number_format((float)$s['rating'],1)?></div>
      </div>
      <?php endforeach; ?>
      <?php if(empty($topStaff)): ?><p style="color:#9B8B7E;font-size:13px;text-align:center;padding:16px 0">No staff data yet.</p><?php endif; ?>
    </div>
  </div>
</div>

<!-- Recent Orders -->
<div class="admin-card" style="padding:0">
  <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0;display:flex;align-items:center;justify-content:space-between">
    <div class="admin-card-title">📦 Recent Orders</div>
    <a href="?service=<?=$service?>&tab=orders" class="admin-card-action">View All Orders</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Order ID</th><th>Pet</th><th>Customer</th><th>Service</th><th>Groomer</th><th>Status</th><th>Schedule</th><th>Total</th></tr></thead>
      <tbody>
        <?php if(empty($recent)): ?>
        <tr><td colspan="8" style="text-align:center;padding:32px;color:#9B8B7E"><?=$svcIcons[$service]?> Belum ada order.</td></tr>
        <?php else: foreach($recent as $b):
          $sm=['pending'=>'pending','confirmed'=>'in-progress','in_progress'=>'in-progress','completed'=>'completed','cancelled'=>'cancelled','walking'=>'walking','on_trip'=>'on-trip','checked_in'=>'in-progress'];
          $bc=$sm[$b['status']??'pending']??'pending';
        ?>
        <tr>
          <td class="order-id"><?=htmlspecialchars($b['id']??'-')?></td>
          <td><div class="table-pet"><div class="pet-avatar"><?=$svcIcons[$service]?></div><?=htmlspecialchars($b['pet_name']??'-')?></div></td>
          <td style="font-size:13px"><?=htmlspecialchars($b['cname']??'-')?></td>
          <td style="font-size:12px;color:#9B8B7E"><?=ucfirst($service)?></td>
          <td style="font-size:12px;color:#9B8B7E"><?=htmlspecialchars($b['sname']??'—')?></td>
          <td><span class="badge <?=$bc?>"><?=ucfirst(str_replace('_',' ',$b['status']??''))?></span></td>
          <td style="font-size:12px;color:#9B8B7E"><?=$b['booking_date']?date('d M, H:i',strtotime($b['booking_date'].' '.($b['booking_time']??'00:00'))):'-'?></td>
          <td style="font-weight:700;color:#E8742A"><?=formatRupiah((int)$b['total_amount'])?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($activeTab === 'orders' || $activeTab === 'reservations'): ?>
<!-- ══ ORDERS TAB ══════════════════════════════════════════════ -->
<?php
$filterSt = getParam('status','all');
$search   = getParam('q','');
$where    = ["b.service_type=?"]; $params=[$service];
if ($filterSt!=='all'){ $where[]="b.status=?"; $params[]=$filterSt; }
if ($search){ $where[]="(b.id LIKE ? OR b.pet_name LIKE ? OR u.name LIKE ?)"; $s="%$search%"; $params=array_merge($params,[$s,$s,$s]); }
$ws = implode(' AND ',$where);
$orderRows = dbRows("SELECT b.*, u.name AS cname, s.name AS sname FROM bookings b LEFT JOIN users u ON b.user_id=u.id LEFT JOIN staff s ON b.staff_id=s.id WHERE $ws ORDER BY b.created_at DESC LIMIT 50",$params);
?>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center">
  <form method="GET" style="flex:1;max-width:300px">
    <input type="hidden" name="service" value="<?=$service?>">
    <input type="hidden" name="tab" value="<?=$activeTab?>">
    <input type="text" name="q" value="<?=htmlspecialchars($search)?>" placeholder="Cari order, pet, customer..." style="width:100%;padding:9px 14px;border:1.5px solid #EDE4DA;border-radius:10px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box" onfocus="this.style.borderColor='#E8742A'" onblur="this.style.borderColor='#EDE4DA'">
  </form>
  <?php foreach(['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','in_progress'=>'In Progress','completed'=>'Completed','cancelled'=>'Cancelled'] as $k=>$lbl): ?>
  <a href="?service=<?=$service?>&tab=<?=$activeTab?>&status=<?=$k?><?=$search?'&q='.urlencode($search):''?>"
     style="padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;border:1.5px solid <?=$filterSt===$k?'#E8742A':'#EDE4DA'?>;background:<?=$filterSt===$k?'#E8742A':'#fff'?>;color:<?=$filterSt===$k?'#fff':'#9B8B7E'?>"><?=$lbl?></a>
  <?php endforeach; ?>
</div>

<div class="admin-card" style="padding:0">
  <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0;display:flex;align-items:center;justify-content:space-between">
    <div class="admin-card-title"><?=$svcNames[$service]?> Orders</div>
    <span style="font-size:12px;color:#9B8B7E"><?=count($orderRows)?> records</span>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr>
        <th>Order ID</th><th>Pet</th><th>Customer</th>
        <?php if($service==='grooming'): ?><th>Groomer</th><th>Package</th><?php endif; ?>
        <?php if($service==='hotel'):    ?><th>Hotel</th><th>Check In</th><th>Check Out</th><?php endif; ?>
        <?php if($service==='walking'):  ?><th>Walker</th><th>Duration</th><?php endif; ?>
        <?php if($service==='taxi'):     ?><th>Driver</th><th>Route</th><?php endif; ?>
        <th>Status</th><th>Schedule</th><th>Total</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php if(empty($orderRows)): ?>
        <tr><td colspan="10" style="text-align:center;padding:32px;color:#9B8B7E">No bookings found.</td></tr>
        <?php else: foreach($orderRows as $b):
          $sm=['pending'=>'pending','confirmed'=>'in-progress','in_progress'=>'in-progress','walking'=>'walking','on_trip'=>'on-trip','completed'=>'completed','cancelled'=>'cancelled','checked_in'=>'in-progress'];
          $bc=$sm[$b['status']??'pending']??'pending';
        ?>
        <tr>
          <td class="order-id"><?=htmlspecialchars($b['id']??'-')?></td>
          <td><div class="table-pet"><div class="pet-avatar"><?=$svcIcons[$service]?></div><?=htmlspecialchars($b['pet_name']??'-')?></div></td>
          <td><?=htmlspecialchars($b['cname']??'-')?></td>
          <?php if($service==='grooming'): ?>
          <td style="font-size:12px"><?=htmlspecialchars($b['sname']??'—')?></td>
          <td style="font-size:12px;color:#9B8B7E"><?=htmlspecialchars($b['package_name']??'—')?></td>
          <?php endif; if($service==='hotel'): ?>
          <td style="font-size:12px"><?=htmlspecialchars($b['hotel_name']??'—')?></td>
          <td style="font-size:12px"><?=$b['check_in']?date('d M Y',strtotime($b['check_in'])):'-'?></td>
          <td style="font-size:12px"><?=$b['check_out']?date('d M Y',strtotime($b['check_out'])):'-'?></td>
          <?php endif; if($service==='walking'): ?>
          <td style="font-size:12px"><?=htmlspecialchars($b['sname']??'—')?></td>
          <td style="font-size:12px"><?=htmlspecialchars($b['duration']??'—')?> min</td>
          <?php endif; if($service==='taxi'): ?>
          <td style="font-size:12px"><?=htmlspecialchars($b['sname']??'—')?></td>
          <td style="font-size:12px;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=htmlspecialchars($b['pickup_address']??'—')?></td>
          <?php endif; ?>
          <td><span class="badge <?=$bc?>"><?=ucfirst(str_replace('_',' ',$b['status']??''))?></span></td>
          <td style="font-size:12px;color:#9B8B7E;white-space:nowrap"><?=$b['booking_date']?date('d M Y',strtotime($b['booking_date'])):'-'?></td>
          <td style="font-weight:700;color:#E8742A"><?=formatRupiah((int)$b['total_amount'])?></td>
          <td>
            <div style="display:flex;gap:5px">
              <?php if(in_array($b['status'],['pending','confirmed'])): ?>
              <form method="POST" action="<?=APP_URL?>/admin/bookings-action.php" style="display:inline">
                <?=csrfField()?>
                <input type="hidden" name="id" value="<?=$b['id']?>">
                <input type="hidden" name="status" value="<?=$b['status']==='pending'?'confirmed':'in_progress'?>">
                <button type="submit" class="admin-btn success sm">✓</button>
              </form>
              <?php endif; ?>
              <?php if(in_array($b['status'],['in_progress','walking','on_trip','checked_in'])): ?>
              <form method="POST" action="<?=APP_URL?>/admin/bookings-action.php" style="display:inline">
                <?=csrfField()?>
                <input type="hidden" name="id" value="<?=$b['id']?>">
                <input type="hidden" name="status" value="completed">
                <button type="submit" class="admin-btn primary sm">Done</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($activeTab === 'queue'): ?>
<!-- ══ GROOMING QUEUE ══════════════════════════════════════════ -->
<?php
$queue = dbRows("SELECT b.*, u.name AS cname, s.name AS sname, gp.name AS pkg_name
  FROM bookings b
  LEFT JOIN users u ON b.user_id=u.id
  LEFT JOIN staff s ON b.staff_id=s.id
  LEFT JOIN grooming_packages gp ON b.package_id=gp.id
  WHERE b.service_type='grooming' AND b.status IN('confirmed','in_progress','bathing','drying','styling')
    AND b.booking_date=CURDATE()
  ORDER BY b.booking_time");
$statusColors=['confirmed'=>'#CCE5FF|#004085','in_progress'=>'#FFF3CD|#856404','bathing'=>'#D4EDDA|#155724','drying'=>'#D4EDDA|#155724','styling'=>'#D4EDDA|#155724'];
?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px">
  <?php if(empty($queue)): ?>
  <div style="grid-column:1/-1;text-align:center;padding:40px;background:#fff;border-radius:16px;color:#9B8B7E">
    <div style="font-size:40px;margin-bottom:12px">✂️</div>
    <p>No active grooming sessions today.</p>
  </div>
  <?php else: foreach($queue as $q):
    $sc=explode('|',$statusColors[$q['status']??'confirmed']??'#E9ECEF|#495057');
  ?>
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.06);border:1.5px solid #F5EAE0">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
      <div style="width:44px;height:44px;background:#FFF3E6;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0">🐶</div>
      <div style="flex:1">
        <div style="font-size:14px;font-weight:700;color:#1A1108"><?=htmlspecialchars($q['pet_name']??'-')?></div>
        <div style="font-size:11px;color:#9B8B7E"><?=htmlspecialchars($q['cname']??'-')?></div>
      </div>
      <span style="background:<?=$sc[0]?>;color:<?=$sc[1]?>;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px"><?=ucfirst(str_replace('_',' ',$q['status']??''))?></span>
    </div>
    <div style="display:flex;flex-direction:column;gap:4px;font-size:12px;color:#9B8B7E">
      <div>✂️ <?=htmlspecialchars($q['pkg_name']??'—')?></div>
      <div>👤 <?=htmlspecialchars($q['sname']??'—')?></div>
      <div>🕐 <?=$q['booking_time']?date('H:i',strtotime($q['booking_time'])):'-'?></div>
    </div>
    <div style="display:flex;gap:6px;margin-top:12px">
      <?php $nextStatus=['confirmed'=>['in_progress','Start'],'in_progress'=>['bathing','Bathing'],'bathing'=>['drying','Drying'],'drying'=>['styling','Styling'],'styling'=>['completed','Done ✓']]; ?>
      <?php if(isset($nextStatus[$q['status']])): [$ns,$nl]=$nextStatus[$q['status']]; ?>
      <form method="POST" action="<?=APP_URL?>/admin/bookings-action.php">
        <?=csrfField()?>
        <input type="hidden" name="id" value="<?=$q['id']?>">
        <input type="hidden" name="status" value="<?=$ns?>">
        <input type="hidden" name="redirect" value="<?=APP_URL?>/admin/dashboard.php?service=grooming&tab=queue">
        <button type="submit" class="admin-btn primary sm"><?=$nl?></button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>

<?php elseif ($activeTab === 'performance'): ?>
<!-- ══ GROOMER PERFORMANCE ════════════════════════════════════ -->
<?php $groomers = dbRows("SELECT s.*, COUNT(b.id) AS jobs, ROUND(AVG(b.total_amount)) AS avg_rev FROM staff s LEFT JOIN bookings b ON b.staff_id=s.id AND b.status='completed' WHERE s.department='grooming' GROUP BY s.id ORDER BY s.rating DESC"); ?>
<div class="admin-card" style="padding:0">
  <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0"><div class="admin-card-title">Groomer Performance</div></div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>#</th><th>Groomer</th><th>Status</th><th>Completed Jobs</th><th>Avg Revenue</th><th>Rating</th></tr></thead>
      <tbody>
        <?php foreach($groomers as $i=>$g): ?>
        <tr>
          <td style="color:#9B8B7E;font-weight:700">#<?=$i+1?></td>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <img src="<?=APP_URL?>/<?=htmlspecialchars($g['photo']??'')?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover" onerror="this.src='https://ui-avatars.com/api/?name=<?=urlencode($g['name'])?>&background=E8742A&color=fff&size=36'">
              <div><div style="font-size:13px;font-weight:700;color:#1A1108"><?=htmlspecialchars($g['name'])?></div><div style="font-size:11px;color:#9B8B7E"><?=htmlspecialchars($g['experience']??'')?></div></div>
            </div>
          </td>
          <td><span class="badge <?=$g['status']==='available'?'active':'cancelled'?>"><?=ucfirst($g['status']??'')?></span></td>
          <td style="font-weight:700"><?=$g['jobs']?></td>
          <td style="color:#E8742A;font-weight:700"><?=formatRupiah((int)$g['avg_rev'])?></td>
          <td style="color:#F5A623;font-weight:700">★ <?=number_format((float)$g['rating'],1)?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($activeTab === 'tracking'): ?>
<!-- ══ LIVE TRACKING (Walking/Taxi) ═══════════════════════════ -->
<?php
$activeTracks = dbRows("SELECT b.*, u.name AS cname, s.name AS sname FROM bookings b LEFT JOIN users u ON b.user_id=u.id LEFT JOIN staff s ON b.staff_id=s.id WHERE b.service_type=? AND b.status IN('walking','on_trip') ORDER BY b.updated_at DESC",[$service]);
?>
<div class="admin-grid-2">
  <!-- Map placeholder -->
  <div class="admin-card" style="height:400px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#e8f4e8,#d4ecd4)">
    <div style="text-align:center">
      <div style="font-size:48px;margin-bottom:12px">🗺️</div>
      <div style="font-size:15px;font-weight:700;color:#155724">Live <?=$service==='taxi'?'Taxi':'Walking'?> Tracking</div>
      <div style="font-size:12px;color:#155724;margin-top:4px"><?=count($activeTracks)?> active now</div>
    </div>
  </div>
  <!-- Active list -->
  <div class="admin-card">
    <div class="admin-card-header"><div class="admin-card-title">Active <?=$service==='taxi'?'Rides':'Walks'?></div><span style="background:#D4EDDA;color:#155724;font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px">LIVE</span></div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php if(empty($activeTracks)): ?>
      <p style="color:#9B8B7E;text-align:center;padding:20px">No active <?=$service==='taxi'?'rides':'walks'?> right now.</p>
      <?php else: foreach($activeTracks as $t): ?>
      <div style="background:#F9F5F0;border-radius:14px;padding:14px">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
          <img src="https://ui-avatars.com/api/?name=<?=urlencode($t['cname']??'P')?>&background=E8742A&color=fff&size=36" style="width:36px;height:36px;border-radius:50%">
          <div style="flex:1">
            <div style="font-size:13px;font-weight:700;color:#1A1108"><?=htmlspecialchars($t['pet_name']??'-')?></div>
            <div style="font-size:11px;color:#9B8B7E"><?=htmlspecialchars($t['cname']??'-')?></div>
          </div>
          <span style="background:#D4EDDA;color:#155724;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px"><?=ucfirst(str_replace('_',' ',$t['status']??''))?></span>
        </div>
        <div style="font-size:11px;color:#9B8B7E">👤 <?=htmlspecialchars($t['sname']??'—')?> &nbsp;·&nbsp; 🕐 <?=$t['booking_time']??'—'?></div>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<?php elseif ($activeTab === 'drivers' || $activeTab === 'walkers'): ?>
<!-- ══ DRIVER/WALKER MANAGEMENT ═══════════════════════════════ -->
<?php $drivers = dbRows("SELECT s.*, COUNT(b.id) AS trips FROM staff s LEFT JOIN bookings b ON b.staff_id=s.id AND b.status='completed' WHERE s.department=? GROUP BY s.id ORDER BY s.rating DESC",[$service]); ?>
<div class="admin-stats-row" style="margin-bottom:20px">
  <div class="admin-stat-card"><div class="stat-icon green">✅</div><div class="stat-value"><?=count(array_filter($drivers,fn($d)=>$d['status']==='available'))?></div><div class="stat-label">Active <?=$service==='taxi'?'Drivers':'Walkers'?></div></div>
  <div class="admin-stat-card"><div class="stat-icon orange">⭐</div><div class="stat-value"><?=count($drivers)>0?number_format(array_sum(array_column($drivers,'rating'))/count($drivers),1):'0'?></div><div class="stat-label">Avg Rating</div></div>
  <div class="admin-stat-card"><div class="stat-icon blue">📋</div><div class="stat-value"><?=$totalOrders?></div><div class="stat-label">Total Trips Today</div></div>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px">
  <?php foreach($drivers as $d): $stC=['available'=>'#D4EDDA|#155724','busy'=>'#FFF3CD|#856404','on_leave'=>'#F8D7DA|#721c24','offline'=>'#E9ECEF|#495057']; $sc=explode('|',$stC[$d['status']??'offline']??'#E9ECEF|#495057'); ?>
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.06);border:1.5px solid #F5EAE0;text-align:center">
    <img src="<?=APP_URL?>/<?=htmlspecialchars($d['photo']??'')?>" style="width:60px;height:60px;border-radius:50%;object-fit:cover;margin:0 auto 10px;display:block" onerror="this.src='https://ui-avatars.com/api/?name=<?=urlencode($d['name'])?>&background=E8742A&color=fff&size=60'">
    <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:2px"><?=htmlspecialchars($d['name'])?></div>
    <div style="font-size:11px;color:#9B8B7E;margin-bottom:8px"><?=htmlspecialchars($d['experience']??'')?></div>
    <span style="background:<?=$sc[0]?>;color:<?=$sc[1]?>;font-size:11px;font-weight:700;padding:3px 12px;border-radius:20px"><?=ucfirst(str_replace('_',' ',$d['status']??''))?></span>
    <div style="display:flex;justify-content:space-around;margin-top:12px;padding-top:12px;border-top:1px solid #F5EAE0">
      <div><div style="font-size:15px;font-weight:800;color:#E8742A"><?=$d['trips']?></div><div style="font-size:9px;color:#9B8B7E;text-transform:uppercase">Trips</div></div>
      <div><div style="font-size:15px;font-weight:800;color:#F5A623">★ <?=number_format((float)$d['rating'],1)?></div><div style="font-size:9px;color:#9B8B7E;text-transform:uppercase">Rating</div></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php elseif ($activeTab === 'rooms'): ?>
<!-- ══ ROOM MANAGEMENT ════════════════════════════════════════ -->
<?php $rooms = dbRows("SELECT r.*, h.name AS hotel_name, b.pet_name, b.user_id, u.name AS guest_name, b.check_in, b.check_out, b.status AS booking_status FROM hotel_rooms r LEFT JOIN pet_hotels h ON r.hotel_id=h.id LEFT JOIN bookings b ON b.service_type='hotel' AND b.status IN('confirmed','checked_in') AND b.check_in<=CURDATE() AND b.check_out>=CURDATE() AND b.hotel_id=h.id LEFT JOIN users u ON b.user_id=u.id ORDER BY h.name, r.room_type"); ?>
<div class="admin-card" style="padding:0">
  <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0"><div class="admin-card-title">Room Occupancy</div></div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Hotel</th><th>Room Type</th><th>Price/Night</th><th>Status</th><th>Guest</th><th>Pet</th><th>Check In</th><th>Check Out</th></tr></thead>
      <tbody>
        <?php foreach($rooms as $r): $occ=!empty($r['guest_name']); ?>
        <tr>
          <td style="font-size:13px;font-weight:600"><?=htmlspecialchars($r['hotel_name']??'-')?></td>
          <td style="font-size:12px;text-transform:capitalize"><?=htmlspecialchars($r['room_type']??'-')?></td>
          <td style="font-weight:700;color:#E8742A"><?=formatRupiah((int)$r['price'])?></td>
          <td><span class="badge <?=$occ?'in-progress':'active'?>"><?=$occ?'Occupied':'Available'?></span></td>
          <td style="font-size:12px"><?=htmlspecialchars($r['guest_name']??'—')?></td>
          <td style="font-size:12px"><?=htmlspecialchars($r['pet_name']??'—')?></td>
          <td style="font-size:12px;color:#9B8B7E"><?=$r['check_in']?date('d M',strtotime($r['check_in'])):'-'?></td>
          <td style="font-size:12px;color:#9B8B7E"><?=$r['check_out']?date('d M',strtotime($r['check_out'])):'-'?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($activeTab === 'checkinout'): ?>
<!-- ══ CHECK IN/OUT ════════════════════════════════════════════ -->
<?php
$arrivals   = dbRows("SELECT b.*, u.name AS cname FROM bookings b LEFT JOIN users u ON b.user_id=u.id WHERE b.service_type='hotel' AND b.check_in=CURDATE() ORDER BY b.created_at");
$departures = dbRows("SELECT b.*, u.name AS cname FROM bookings b LEFT JOIN users u ON b.user_id=u.id WHERE b.service_type='hotel' AND b.check_out=CURDATE() ORDER BY b.created_at");
?>
<div class="admin-grid-2">
  <div class="admin-card">
    <div class="admin-card-header"><div class="admin-card-title">✈️ Arrivals Today (<?=count($arrivals)?>)</div></div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php if(empty($arrivals)): ?><p style="color:#9B8B7E;text-align:center;padding:20px">No arrivals today.</p><?php else: foreach($arrivals as $a): ?>
      <div style="display:flex;align-items:center;gap:12px;padding:12px;background:#F9F5F0;border-radius:12px">
        <div style="width:40px;height:40px;background:#FFF3E6;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">🐶</div>
        <div style="flex:1"><div style="font-size:13px;font-weight:700;color:#1A1108"><?=htmlspecialchars($a['pet_name']??'-')?></div><div style="font-size:11px;color:#9B8B7E"><?=htmlspecialchars($a['cname']??'-')?> · <?=$a['check_in']?' → '.date('d M',strtotime($a['check_out'])):''?></div></div>
        <span class="badge <?=$a['status']==='checked_in'?'active':'in-progress'?>"><?=ucfirst(str_replace('_',' ',$a['status']??''))?></span>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
  <div class="admin-card">
    <div class="admin-card-header"><div class="admin-card-title">🚪 Departures Today (<?=count($departures)?>)</div></div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php if(empty($departures)): ?><p style="color:#9B8B7E;text-align:center;padding:20px">No departures today.</p><?php else: foreach($departures as $d): ?>
      <div style="display:flex;align-items:center;gap:12px;padding:12px;background:#F9F5F0;border-radius:12px">
        <div style="width:40px;height:40px;background:#FFF3E6;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">🐶</div>
        <div style="flex:1"><div style="font-size:13px;font-weight:700;color:#1A1108"><?=htmlspecialchars($d['pet_name']??'-')?></div><div style="font-size:11px;color:#9B8B7E"><?=htmlspecialchars($d['cname']??'-')?></div></div>
        <span class="badge <?=$d['status']==='completed'?'completed':'in-progress'?>"><?=ucfirst(str_replace('_',' ',$d['status']??''))?></span>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

</div><!-- /admin-content -->
<?php include __DIR__.'/_foot.php'; ?>
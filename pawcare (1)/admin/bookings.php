<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();

$service   = getParam('service', 'grooming');
$validSvc  = ['grooming','hotel','walking','taxi'];
if (!in_array($service, $validSvc)) $service = 'grooming';

$admin     = getCurrentAdmin();
$svcNames  = ['grooming'=>'Grooming','hotel'=>'Pet Hotel','walking'=>'Pet Walking','taxi'=>'Pet Taxi'];
$svcIcons  = ['grooming'=>'✂️','hotel'=>'🏨','walking'=>'🦮','taxi'=>'🚗'];

$filterStatus = getParam('status', 'all');

// Load bookings (from dummy config or session)
$allBookings = $DUMMY_BOOKINGS ?? [];
$bookings    = array_values(array_filter($allBookings, fn($b) => ($b['service_type'] ?? '') === $service));
if ($filterStatus !== 'all') {
    $bookings = array_values(array_filter($bookings, fn($b) => ($b['status'] ?? '') === $filterStatus));
}
usort($bookings, fn($a,$b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));

$counts = ['all'=>0,'pending'=>0,'in_progress'=>0,'completed'=>0,'cancelled'=>0];
foreach (array_filter($allBookings, fn($b)=>($b['service_type']??'')===$service) as $b) {
    $counts['all']++;
    $st = $b['status'] ?? '';
    if (isset($counts[$st])) $counts[$st]++;
}

$pageTitle     = $svcNames[$service].' Orders — PawCare Admin';
$activeSection = $service;
include __DIR__.'/_head.php';
?>

<div class="admin-topbar">
  <button onclick="openSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="admin-topbar-title"><div class="service-icon"><?= $svcIcons[$service] ?></div><?= $svcNames[$service] ?> — Orders</div>
  <a href="<?= APP_URL ?>/admin/dashboard.php?service=<?= $service ?>" class="admin-btn secondary sm" style="margin-left:auto">← Dashboard</a>
</div>

<!-- Service tabs -->
<div class="admin-tabs">
  <?php foreach($svcNames as $k=>$n): ?>
  <a href="?service=<?= $k ?>" class="admin-tab <?= $service===$k?'active':'' ?>"><?= $svcIcons[$k].' '.$n ?></a>
  <?php endforeach; ?>
</div>

<div class="admin-content">

  <!-- Status filter pills -->
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
    <?php foreach(['all'=>'All','pending'=>'Pending','in_progress'=>'In Progress','completed'=>'Completed','cancelled'=>'Cancelled'] as $k=>$label): ?>
    <a href="?service=<?= $service ?>&status=<?= $k ?>"
       style="padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;border:1.5px solid <?= $filterStatus===$k?'#E8742A':'#EDE4DA' ?>;background:<?= $filterStatus===$k?'#E8742A':'#fff' ?>;color:<?= $filterStatus===$k?'#fff':'#9B8B7E' ?>;transition:.15s">
      <?= $label ?> <span style="font-size:10px">(<?= $counts[$k] ?? 0 ?>)</span>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Table -->
  <div class="admin-card" style="padding:0">
    <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0;display:flex;align-items:center;justify-content:space-between">
      <div class="admin-card-title"><?= $svcNames[$service] ?> Bookings</div>
      <span style="font-size:12px;color:#9B8B7E"><?= count($bookings) ?> records</span>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr>
          <th>Order ID</th><th>Pet</th><th>Customer</th>
          <?php if ($service==='grooming'): ?><th>Groomer</th><th>Package</th><?php endif; ?>
          <?php if ($service==='hotel'):    ?><th>Hotel</th><th>Room</th><?php endif; ?>
          <?php if ($service==='walking'):  ?><th>Walker</th><th>Durasi</th><?php endif; ?>
          <?php if ($service==='taxi'):     ?><th>Driver</th><th>Rute</th><?php endif; ?>
          <th>Tanggal</th><th>Status</th><th>Total</th><th>Aksi</th>
        </tr></thead>
        <tbody>
          <?php if (empty($bookings)): ?>
          <tr><td colspan="10" style="text-align:center;padding:40px;color:#9B8B7E">
            <?= $svcIcons[$service] ?> Tidak ada booking ditemukan.
          </td></tr>
          <?php else: foreach ($bookings as $b):
            $sm = ['pending'=>'pending','confirmed'=>'in-progress','in_progress'=>'in-progress','walking'=>'walking','on_trip'=>'on-trip','completed'=>'completed','cancelled'=>'cancelled'];
            $bc = $sm[$b['status']??'pending'] ?? 'pending';
          ?>
          <tr>
            <td class="order-id"><?= htmlspecialchars($b['id']??'-') ?></td>
            <td><div class="table-pet"><div class="pet-avatar"><?= $svcIcons[$service] ?></div><?= htmlspecialchars($b['pet_name']??'-') ?></div></td>
            <td style="font-size:13px"><?= htmlspecialchars($b['customer_name']??$b['cname']??'-') ?></td>

            <?php if ($service==='grooming'): ?>
            <td style="font-size:12px"><?= htmlspecialchars($b['groomer']??'—') ?></td>
            <td style="font-size:12px"><?= htmlspecialchars($b['package']??'-') ?></td>
            <?php endif; ?>
            <?php if ($service==='hotel'): ?>
            <td style="font-size:12px"><?= htmlspecialchars($b['hotel_name']??'-') ?></td>
            <td style="font-size:12px"><?= htmlspecialchars($b['room_type']??'-') ?></td>
            <?php endif; ?>
            <?php if ($service==='walking'): ?>
            <td style="font-size:12px"><?= htmlspecialchars($b['walker']??'—') ?></td>
            <td style="font-size:12px"><?= ($b['duration']??'-').' min' ?></td>
            <?php endif; ?>
            <?php if ($service==='taxi'): ?>
            <td style="font-size:12px"><?= htmlspecialchars($b['driver']??'—') ?></td>
            <td style="font-size:12px;max-width:140px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><?= htmlspecialchars($b['route']??$b['pickup']??'-') ?></td>
            <?php endif; ?>

            <td style="font-size:12px;color:#9B8B7E;white-space:nowrap"><?= htmlspecialchars($b['date']??'-') ?></td>
            <td><span class="badge <?= $bc ?>"><?= ucfirst(str_replace('_',' ',$b['status']??'')) ?></span></td>
            <td style="font-weight:700;color:#E8742A;white-space:nowrap"><?= formatRupiah((int)($b['total_amount']??$b['price']??0)) ?></td>
            <td>
              <button onclick="viewBooking('<?= htmlspecialchars($b['id']??'') ?>')" class="admin-btn secondary sm">Detail</button>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Detail modal -->
<div class="admin-modal-overlay" id="bookingModal">
  <div class="admin-modal">
    <div class="admin-modal-header">
      <h3>📋 Booking Detail</h3>
      <button class="admin-modal-close" onclick="document.getElementById('bookingModal').classList.remove('open')">✕</button>
    </div>
    <div id="bookingModalBody" style="font-size:13px;color:#555;line-height:1.8">Loading…</div>
  </div>
</div>

<script>
var bookings = <?= json_encode(array_values($allBookings)) ?>;
function viewBooking(id) {
  var b = bookings.find(function(x){ return x.id == id; });
  if (!b) { document.getElementById('bookingModalBody').innerHTML = '<p>Not found.</p>'; }
  else {
    document.getElementById('bookingModalBody').innerHTML =
      '<table style="width:100%;border-collapse:collapse">' +
      row('Order ID', b.id) + row('Pet', b.pet_name||'-') +
      row('Customer', b.customer_name||b.cname||'-') +
      row('Service', b.service_type||'-') +
      row('Date', b.date||'-') + row('Status', b.status||'-') +
      row('Total', 'Rp ' + parseInt(b.total_amount||b.price||0).toLocaleString('id-ID')) +
      '</table>';
  }
  document.getElementById('bookingModal').classList.add('open');
}
function row(k, v) {
  return '<tr><td style="padding:5px 0;color:#9B8B7E;width:120px">'+k+'</td><td style="font-weight:600;color:#1A1108">'+v+'</td></tr>';
}
</script>
<?php include __DIR__.'/_foot.php'; ?>
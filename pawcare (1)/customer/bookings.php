<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location:'.APP_URL.'/auth/login.php'); exit; }

$filter = getParam('status', 'all');

// ── Handle cancel ─────────────────────────────────────────
if (isPost() && postParam('action') === 'cancel_booking') {
    requireCsrf();
    $bid = postParam('booking_id');
    $bk  = $bid ? dbRow("SELECT * FROM bookings WHERE id=? AND user_id=?", [$bid, (int)$user['id']]) : null;
    if ($bk && in_array($bk['status'], ['pending','confirmed'])) {
        dbExec("UPDATE bookings SET status='cancelled', updated_at=NOW() WHERE id=?", [$bid]);
        setFlash('success', 'Booking '.$bid.' berhasil dibatalkan.');
    } else {
        setFlash('error', 'Tidak dapat membatalkan booking ini.');
    }
    header('Location:'.APP_URL.'/customer/bookings.php?status='.$filter);
    exit;
}

// ── Handle review ─────────────────────────────────────────
if (isPost() && postParam('action') === 'submit_review') {
    requireCsrf();
    $bid    = postParam('booking_id');
    $rating = postInt('rating', 5);
    $comment= postParam('comment', 500);
    $bk     = $bid ? dbRow("SELECT * FROM bookings WHERE id=? AND user_id=? AND status='completed'", [$bid, (int)$user['id']]) : null;
    if ($bk && $rating >= 1 && $rating <= 5) {
        dbExec("INSERT INTO reviews (user_id, booking_id, service_type, rating, comment, is_published, created_at)
                VALUES (?,?,?,?,?,1,NOW())",
            [$user['id'], $bid, $bk['service_type'], $rating, $comment]);
        setFlash('success', 'Review berhasil dikirim! Terima kasih 🎉');
    }
    header('Location:'.APP_URL.'/customer/bookings.php?status='.$filter);
    exit;
}

// ── Fetch & normalize bookings ────────────────────────────
$rawBooks = getBookingsByCustomer((int)$user['id']);

function normalizeB(array $b): array {
    return [
        'id'             => $b['id']           ?? '',
        'type'           => $b['service_type'] ?? ($b['type'] ?? 'grooming'),
        'pet_name'       => $b['pet_name']     ?? '',
        'status'         => $b['status']       ?? 'pending',
        'date'           => $b['booking_date'] ?? ($b['date'] ?? ''),
        'time'           => $b['booking_time'] ?? ($b['time'] ?? ''),
        'check_in'       => $b['check_in']     ?? '',
        'check_out'      => $b['check_out']    ?? '',
        'nights'         => $b['nights']       ?? 0,
        'total'          => $b['total_amount'] ?? ($b['total'] ?? 0),
        'payment_method' => $b['payment_method'] ?? '',
        'payment_status' => $b['payment_status'] ?? 'unpaid',
        'pickup'         => $b['pickup_address'] ?? '',
        'destination'    => $b['destination']  ?? '',
    ];
}
$bookings = array_map('normalizeB', $rawBooks);

if ($filter !== 'all') {
    $bookings = array_values(array_filter($bookings, function($b) use ($filter) {
        if ($filter === 'upcoming')    return in_array($b['status'], ['pending','confirmed']);
        if ($filter === 'in_progress') return in_array($b['status'], ['in_progress','walking','checked_in','on_trip','bathing','drying','styling']);
        if ($filter === 'completed')   return $b['status'] === 'completed';
        if ($filter === 'cancelled')   return $b['status'] === 'cancelled';
        return true;
    }));
}

$svcIcons = ['grooming'=>'✂️','walking'=>'🦮','hotel'=>'🏨','taxi'=>'🚗'];
$svcNames = ['grooming'=>'Pet Grooming','walking'=>'Pet Walking','hotel'=>'Pet Hotel','taxi'=>'Pet Taxi'];
$badgeMap = [
    'pending'     => ['Pending',        'badge-pending'],
    'confirmed'   => ['Dikonfirmasi',   'badge-upcoming'],
    'in_progress' => ['Berlangsung',    'badge-active'],
    'walking'     => ['Berjalan',       'badge-active'],
    'bathing'     => ['Dimandikan',     'badge-active'],
    'drying'      => ['Dikeringkan',    'badge-active'],
    'styling'     => ['Ditata',         'badge-active'],
    'checked_in'  => ['Check In',       'badge-active'],
    'on_trip'     => ['Dalam Perjalanan','badge-active'],
    'completed'   => ['Selesai',        'badge-done'],
    'cancelled'   => ['Dibatalkan',     'badge-cancel'],
    'refunded'    => ['Refunded',       'badge-cancel'],
];

$filterTabs = ['all'=>'Semua','upcoming'=>'Upcoming','in_progress'=>'Berjalan','completed'=>'Selesai','cancelled'=>'Dibatalkan'];
$activePage = 'bookings';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Bookings — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/booking.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
  <style>
    .bk-tabs{display:flex;overflow-x:auto;background:#fff;border-bottom:1px solid #F5EAE0;scrollbar-width:none;padding:0 16px}
    .bk-tabs::-webkit-scrollbar{display:none}
    .bk-tab{padding:13px 14px;font-size:12px;font-weight:600;color:#9B8B7E;white-space:nowrap;text-decoration:none;border-bottom:2.5px solid transparent;transition:.2s;font-family:'Poppins',sans-serif;flex-shrink:0}
    .bk-tab.active{color:#E8742A;border-bottom-color:#E8742A}
    .bk-list{padding:16px;display:flex;flex-direction:column;gap:12px;padding-bottom:90px}
    .bk-card{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1.5px solid #F5EAE0;transition:.2s}
    .bk-card:hover{box-shadow:0 6px 20px rgba(0,0,0,.09)}
    .bk-head{display:flex;align-items:center;gap:12px;padding:14px 14px 0}
    .bk-ico{width:46px;height:46px;background:#FFF3E6;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .bk-info{flex:1;min-width:0}
    .bk-title{font-size:13px;font-weight:700;color:#1A1108;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
    .bk-id{font-size:10px;color:#9B8B7E;font-family:monospace;margin-top:1px}
    .badge-pending {background:#FFF3CD;color:#856404;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;flex-shrink:0}
    .badge-upcoming{background:#CCE5FF;color:#004085;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;flex-shrink:0}
    .badge-active  {background:#D4EDDA;color:#155724;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;flex-shrink:0}
    .badge-done    {background:#E9ECEF;color:#495057;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;flex-shrink:0}
    .badge-cancel  {background:#F8D7DA;color:#721c24;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;flex-shrink:0}
    .bk-body{padding:10px 14px}
    .bk-row{display:flex;align-items:flex-start;gap:8px;font-size:12px;color:#9B8B7E;margin-bottom:5px}
    .bk-foot{display:flex;align-items:center;justify-content:space-between;padding:10px 14px 14px;border-top:1px solid #F5EAE0;flex-wrap:wrap;gap:8px}
    .bk-total{font-size:14px;font-weight:800;color:#E8742A}
    .bk-acts{display:flex;gap:6px;flex-wrap:wrap}
    .bk-btn{font-size:11px;font-weight:700;font-family:'Poppins',sans-serif;padding:6px 12px;border-radius:10px;border:none;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px;transition:.2s}
    .bk-btn-track {background:rgba(232,116,42,.10);color:#E8742A}
    .bk-btn-track:hover{background:rgba(232,116,42,.18)}
    .bk-btn-review{background:#F5EAE0;color:#6B5B4E}
    .bk-btn-review:hover{background:#EDE0D4}
    .bk-btn-cancel{background:#F8D7DA;color:#721c24}
    .bk-btn-cancel:hover{background:#f1aeb5}
    .bk-empty{padding:60px 20px;text-align:center;color:#9B8B7E;background:#fff;border-radius:18px}
  </style>
</head>
<body>
<div class="app-wrapper">
<?= renderFlash() ?>

<div class="page-header" style="border-bottom:none">
  <div style="width:36px"></div>
  <h2>My Bookings</h2>
  <div style="width:36px"></div>
</div>

<div class="bk-tabs">
  <?php foreach ($filterTabs as $k=>$l): ?>
  <a href="?status=<?=$k?>" class="bk-tab <?= $filter===$k?'active':'' ?>"><?=$l?></a>
  <?php endforeach; ?>
</div>

<div class="bk-list">
<?php if (empty($bookings)): ?>
<div class="bk-empty animate-fade-in-up">
  <div style="font-size:56px;margin-bottom:16px">📋</div>
  <h3 style="font-size:17px;font-weight:700;color:#1A1108;margin-bottom:8px">Belum ada booking</h3>
  <p style="font-size:13px;line-height:1.6">Mulai booking layanan untuk anjing kesayangan kamu!</p>
  <a href="<?= APP_URL ?>/customer/home.php" style="display:inline-block;background:#E8742A;color:#fff;padding:11px 24px;border-radius:12px;font-size:13px;font-weight:700;text-decoration:none;margin-top:16px">Pesan Sekarang</a>
</div>
<?php else: ?>
<?php foreach ($bookings as $b):
  $type     = $b['type'] ?? 'grooming';
  $ico      = $svcIcons[$type]   ?? '📋';
  $svcName  = $svcNames[$type]   ?? ucfirst((string)$type);
  $statusK  = $b['status']       ?? 'pending';
  [$statusL, $badgeC] = $badgeMap[$statusK] ?? ['Pending','badge-pending'];
  if ($type === 'hotel') {
    $ci = $b['check_in']  ? date('d M Y', strtotime($b['check_in']))  : '-';
    $co = $b['check_out'] ? date('d M Y', strtotime($b['check_out'])) : '-';
    $dateStr = "$ci → $co";
    if ($b['nights']) $dateStr .= " ({$b['nights']} malam)";
  } else {
    $d = $b['date'] ? date('D, d M Y', strtotime($b['date'])) : '-';
    $t = $b['time'] ? date('H:i', strtotime($b['time'])) : '';
    $dateStr = $d . ($t ? " · $t" : '');
  }
  $isActive   = in_array($statusK, ['in_progress','walking','checked_in','on_trip','bathing','drying','styling']);
  $isUpcoming = in_array($statusK, ['pending','confirmed']);
  $isDone     = $statusK === 'completed';
?>
<div class="bk-card animate-fade-in-up">
  <div class="bk-head">
    <div class="bk-ico"><?=$ico?></div>
    <div class="bk-info">
      <div class="bk-title"><?=$svcName?><?= $b['pet_name'] ? ' · '.htmlspecialchars($b['pet_name']) : '' ?></div>
      <div class="bk-id"><?= htmlspecialchars($b['id']) ?></div>
    </div>
    <span class="<?=$badgeC?>"><?=$statusL?></span>
  </div>
  <div class="bk-body">
    <div class="bk-row"><span>📅</span><span><?= htmlspecialchars($dateStr) ?></span></div>
    <?php if ($b['pickup']): ?>
    <div class="bk-row"><span>📍</span><span><?= htmlspecialchars(mb_substr($b['pickup'],0,50)).'...' ?></span></div>
    <?php endif; ?>
    <?php if ($b['payment_method']): ?>
    <div class="bk-row">
      <span>💳</span>
      <span style="text-transform:uppercase;font-weight:600"><?= htmlspecialchars($b['payment_method']) ?></span>
      <span style="margin-left:4px;background:<?=$b['payment_status']==='paid'?'#D4EDDA':'#FFF3CD'?>;color:<?=$b['payment_status']==='paid'?'#155724':'#856404'?>;font-size:9px;font-weight:700;padding:1px 7px;border-radius:10px">
        <?=$b['payment_status']==='paid'?'✓ Paid':'Unpaid'?>
      </span>
    </div>
    <?php endif; ?>
  </div>
  <div class="bk-foot">
    <span class="bk-total"><?= formatRupiah((int)$b['total']) ?></span>
    <div class="bk-acts">
      <?php if ($isActive): ?>
      <a href="<?= APP_URL ?>/services/<?=$type?>.php?tracking=<?= urlencode($b['id']) ?>" class="bk-btn bk-btn-track">📍 Tracking</a>
      <?php endif; ?>
      <?php if ($isDone): ?>
      <button class="bk-btn bk-btn-review" onclick="openReview('<?= addslashes($b['id']) ?>')">⭐ Review</button>
      <?php endif; ?>
      <?php if ($isUpcoming): ?>
      <button class="bk-btn bk-btn-cancel" onclick="openCancel('<?= addslashes($b['id']) ?>')">Batalkan</button>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<?php require_once __DIR__.'/../components/navbar.php'; ?>
</div>

<!-- Review Modal -->
<div id="reviewOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:500;align-items:flex-end;justify-content:center">
  <div style="background:#fff;width:100%;max-width:430px;border-radius:24px 24px 0 0;padding:24px 20px 36px">
    <div style="width:40px;height:4px;background:#E0D8D0;border-radius:2px;margin:0 auto 20px"></div>
    <h3 style="font-size:18px;font-weight:800;color:#1A1108;text-align:center;margin-bottom:16px">How was your experience?</h3>
    <div id="starRow" style="display:flex;justify-content:center;gap:10px;margin-bottom:8px">
      <?php for($i=1;$i<=5;$i++): ?>
      <span onclick="rateStar(<?=$i?>)" data-v="<?=$i?>" style="font-size:36px;cursor:pointer;color:#E0D8D0;transition:.15s">★</span>
      <?php endfor; ?>
    </div>
    <p id="ratingHint" style="text-align:center;font-size:12px;color:#E8742A;font-weight:600;margin-bottom:16px">Select a rating to continue</p>
    <textarea id="reviewTxt" placeholder="Share your experience..." style="width:100%;min-height:90px;border:1.5px solid #EDE4DA;border-radius:14px;padding:12px;font-family:'Poppins',sans-serif;font-size:13px;resize:none;outline:none;box-sizing:border-box;margin-bottom:14px"
      onfocus="this.style.borderColor='#E8742A'" onblur="this.style.borderColor='#EDE4DA'"></textarea>
    <form method="POST" action="" id="reviewForm">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="submit_review">
      <input type="hidden" name="booking_id" id="reviewBid">
      <input type="hidden" name="rating" id="reviewRating" value="0">
      <input type="hidden" name="comment" id="reviewComment">
      <button type="submit" id="reviewBtn" disabled
        style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:14px;font-size:14px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer;opacity:.5;transition:.2s"
        onclick="document.getElementById('reviewComment').value=document.getElementById('reviewTxt').value">
        Submit Review
      </button>
    </form>
  </div>
</div>

<!-- Cancel Modal -->
<div id="cancelOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:500;align-items:center;justify-content:center;padding:20px">
  <div style="background:#fff;width:100%;max-width:360px;border-radius:20px;padding:24px">
    <h3 style="font-size:18px;font-weight:800;color:#1A1108;margin-bottom:8px">Batalkan Booking?</h3>
    <p style="font-size:13px;color:#9B8B7E;margin-bottom:20px">Booking <strong id="cancelBidDisplay"></strong> akan dibatalkan. Tindakan ini tidak dapat diurungkan.</p>
    <form method="POST" action="">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="cancel_booking">
      <input type="hidden" name="booking_id" id="cancelBidInput">
      <div style="display:flex;gap:10px">
        <button type="button" onclick="document.getElementById('cancelOverlay').style.display='none'"
          style="flex:1;padding:13px;background:#F5EAE0;color:#6B5B4E;border:none;border-radius:12px;font-size:13px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Tidak</button>
        <button type="submit" style="flex:1;padding:13px;background:#ef4444;color:#fff;border:none;border-radius:12px;font-size:13px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Ya, Batalkan</button>
      </div>
    </form>
  </div>
</div>

<script>
var selRating = 0;

function openReview(id) {
  selRating = 0;
  document.getElementById('reviewBid').value = id;
  document.getElementById('reviewRating').value = 0;
  document.getElementById('reviewTxt').value = '';
  document.getElementById('reviewBtn').disabled = true;
  document.getElementById('reviewBtn').style.opacity = '.5';
  document.querySelectorAll('#starRow span').forEach(function(s){ s.style.color='#E0D8D0'; });
  document.getElementById('reviewOverlay').style.display = 'flex';
}

function rateStar(n) {
  selRating = n;
  document.getElementById('reviewRating').value = n;
  document.querySelectorAll('#starRow span').forEach(function(s,i){ s.style.color = i<n?'#F5A623':'#E0D8D0'; });
  document.getElementById('reviewBtn').disabled = false;
  document.getElementById('reviewBtn').style.opacity = '1';
  var labels = ['','Buruk','Kurang','Cukup','Bagus','Sangat Bagus!'];
  document.getElementById('ratingHint').textContent = labels[n];
}

document.getElementById('reviewOverlay').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });

function openCancel(id) {
  document.getElementById('cancelBidInput').value = id;
  document.getElementById('cancelBidDisplay').textContent = id;
  document.getElementById('cancelOverlay').style.display = 'flex';
}

document.getElementById('cancelOverlay').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
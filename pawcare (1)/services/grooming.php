<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user     = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location:'.APP_URL.'/auth/login.php'); exit; }

global $PAYMENT_METHODS, $TIME_SLOTS;
$step    = getInt('step', 1);
$trackId = getParam('tracking');
$bookId  = getParam('booking');

// ── Handle POST booking creation ─────────────────────────
if (isPost() && postParam('action') === 'create_grooming') {
    requireCsrf();
    $groomerId = postInt('groomer_id');
    $pkgId     = postInt('package_id');
    $date      = postParam('date');
    $time      = postParam('time');
    $petName   = postParam('pet_name');
    $payMethod = postParam('pay_method', 'qris');
    $notes     = postParam('notes', 500);

    $pkg    = dbRow("SELECT * FROM grooming_packages WHERE id=? AND is_active=1", [$pkgId]);
    $grm    = dbRow("SELECT * FROM staff WHERE id=? AND department='grooming'", [$groomerId]);

    if ($pkg && $grm && $petName && $date && $time) {
        $base  = (int)$pkg['price'];
        $fee   = (int)round($base * SERVICE_TAX_RATE);
        $tax   = (int)round(($base + $fee) * TAX_RATE);
        $total = $base + $fee + $tax;
        $bid   = createBooking([
            'user_id'        => $user['id'],
            'service_type'   => 'grooming',
            'pet_name'       => $petName,
            'staff_id'       => $groomerId,
            'package_id'     => $pkgId,
            'booking_date'   => $date,
            'booking_time'   => $time,
            'status'         => 'confirmed',
            'base_price'     => $base,
            'service_fee'    => $fee,
            'tax_amount'     => $tax,
            'total_amount'   => $total,
            'payment_method' => $payMethod,
            'payment_status' => 'unpaid',
            'notes'          => $notes,
        ]);
        setFlash('success', 'Booking grooming berhasil! ID: '.$bid);
        header('Location:'.APP_URL.'/services/grooming.php?step=5&booking='.urlencode($bid));
        exit;
    }
    setFlash('error', 'Data tidak lengkap. Periksa kembali.');
}

// ── Handle booking cancellation ──────────────────────────
if (isPost() && postParam('action') === 'cancel_booking') {
    requireCsrf();
    $bid = postParam('booking_id');
    $bk  = getBookingById($bid);
    if ($bk && $bk['user_id'] == $user['id'] && in_array($bk['status'], ['pending','confirmed'])) {
        dbExec("UPDATE bookings SET status='cancelled', updated_at=NOW() WHERE id=?", [$bid]);
        setFlash('success', 'Booking berhasil dibatalkan.');
        header('Location:'.APP_URL.'/customer/bookings.php'); exit;
    }
    setFlash('error', 'Tidak dapat membatalkan booking ini.');
}

$groomers = getAllGroomers();
$packages = dbRows("SELECT * FROM grooming_packages WHERE is_active=1 ORDER BY sort_order,price");
$timeSlotsArr = $TIME_SLOTS ?? ['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00'];

$selGid  = getInt('groomer');
$selPid  = getInt('pkg');
$selGrm  = $selGid ? dbRow("SELECT * FROM staff WHERE id=? AND department='grooming'", [$selGid]) : null;
$selPkg  = $selPid ? dbRow("SELECT * FROM grooming_packages WHERE id=?", [$selPid]) : null;
$selDate = getParam('date');
$selTime = getParam('time');
$selPet  = getParam('pet');

$bookingData = null;
if ($bookId) $bookingData = getBookingById($bookId);
if ($trackId) $bookingData = getBookingById($trackId);

$activePage = 'bookings';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
  <title>Pet Grooming — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/booking.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-wrapper">
<?= renderFlash() ?>

<header class="page-header">
  <?php if ($step > 1 && !$trackId): ?>
    <a href="<?= APP_URL ?>/services/grooming.php?step=<?= $step-1 ?><?= $selGid?'&groomer='.$selGid:'' ?><?= $selPid?'&pkg='.$selPid:'' ?>" class="back-btn">←</a>
  <?php else: ?>
    <a href="<?= APP_URL ?>/customer/home.php" class="back-btn">←</a>
  <?php endif; ?>
  <h2 style="color:#E8742A">Pet Grooming</h2>
  <div style="width:36px"></div>
</header>

<?php if ($trackId && $bookingData): ?>
<!-- ══ TRACKING ══════════════════════════════════════════════ -->
<div style="padding:20px 20px 90px">
  <div style="background:#fff;border-radius:20px;padding:16px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1.5px solid #F5EAE0;margin-bottom:16px">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
      <div style="width:48px;height:48px;border-radius:50%;background:#FFF3E6;display:flex;align-items:center;justify-content:center;font-size:22px">✂️</div>
      <div style="flex:1">
        <div style="font-size:14px;font-weight:700;color:#1A1108">Grooming · <?= htmlspecialchars($bookingData['pet_name']??'Pet') ?></div>
        <div style="font-size:11px;color:#9B8B7E"><?= htmlspecialchars($bookingData['id']) ?></div>
      </div>
      <span style="background:#D4EDDA;color:#155724;font-size:10px;font-weight:700;padding:4px 10px;border-radius:20px">In Progress</span>
    </div>
    <?php $steps=[['Picked Up','09:00 AM',true,false],['Arrived at Salon','09:30 AM',true,false],['Bathing','10:00 AM',false,true],['Drying','',false,false],['Styling','',false,false],['Finished','',false,false],['Returning Home','',false,false]]; ?>
    <?php foreach($steps as [$l,$t,$done,$active]): ?>
    <div style="display:flex;align-items:flex-start;gap:12px;padding:8px 0">
      <div style="width:18px;height:18px;border-radius:50%;background:<?=$done?'#22c55e':($active?'#E8742A':'#E0D8D0')?>;flex-shrink:0;margin-top:2px;display:flex;align-items:center;justify-content:center">
        <?php if($done):?><span style="color:#fff;font-size:9px;font-weight:700">✓</span><?php endif;?>
      </div>
      <div><div style="font-size:13px;font-weight:<?=$done||$active?'700':'500'?>;color:<?=$done||$active?'#1A1108':'#C4B4A8'?>"><?=$l?></div><?php if($t):?><div style="font-size:11px;color:#9B8B7E"><?=$t?></div><?php endif;?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="background:linear-gradient(135deg,#e8f4e8,#d4ecd4);border-radius:16px;height:160px;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:6px">
    <div style="font-size:30px">🗺️</div><strong>PawCare Grooming Salon</strong><span style="font-size:11px;color:#555">Jl. Pet Care No.10, Jakarta</span>
  </div>
</div>

<?php elseif ($step === 5 && $bookingData): ?>
<!-- ══ SUCCESS ══════════════════════════════════════════════ -->
<div style="padding:24px 20px 90px;text-align:center">
  <div style="font-size:72px;margin-bottom:16px">✅</div>
  <h2 style="font-size:22px;font-weight:900;color:#1A1108;margin-bottom:8px">Booking Confirmed!</h2>
  <p style="font-size:13px;color:#9B8B7E;margin-bottom:24px">Your pet's grooming session is successfully scheduled.</p>
  <div style="background:#fff;border-radius:20px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1.5px solid #F5EAE0;text-align:left;margin-bottom:16px">
    <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=400&q=80" style="width:100%;height:140px;object-fit:cover;border-radius:14px;margin-bottom:14px" alt="Grooming">
    <div style="font-size:15px;font-weight:800;color:#1A1108;margin-bottom:12px">PawCare Grooming Salon</div>
    <div style="display:flex;flex-direction:column;gap:8px">
      <div style="display:flex;gap:10px;align-items:center"><span style="font-size:16px">📅</span><div><div style="font-size:10px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px">Date &amp; Time</div><div style="font-size:13px;font-weight:600;color:#1A1108"><?= $bookingData['booking_date'] ? date('D, d M Y', strtotime($bookingData['booking_date'])) : '-' ?> · <?= $bookingData['booking_time'] ?? '-' ?></div></div></div>
      <div style="display:flex;gap:10px;align-items:center"><span style="font-size:16px">🐶</span><div><div style="font-size:10px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px">Pet</div><div style="font-size:13px;font-weight:600;color:#1A1108"><?= htmlspecialchars($bookingData['pet_name']??'-') ?></div></div></div>
    </div>
    <div style="border-top:1px solid #F5EAE0;margin-top:14px;padding-top:14px">
      <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E;margin-bottom:4px"><span>Service Fee (5%)</span><span><?= formatRupiah((int)($bookingData['service_fee']??0)) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E;margin-bottom:4px"><span>Tax (11%)</span><span><?= formatRupiah((int)($bookingData['tax_amount']??0)) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;color:#E8742A;margin-top:6px"><span>Total Payment</span><span><?= formatRupiah((int)($bookingData['total_amount']??0)) ?></span></div>
    </div>
  </div>
  <a href="<?= APP_URL ?>/customer/home.php" style="display:block;background:#E8742A;color:#fff;padding:15px;border-radius:14px;font-size:15px;font-weight:700;text-decoration:none;margin-bottom:10px">Back to Home</a>
  <a href="<?= APP_URL ?>/customer/bookings.php" style="color:#E8742A;font-size:13px;font-weight:600">View My Bookings →</a>
</div>

<?php elseif ($step === 4 && $selGrm && $selPkg): ?>
<!-- ══ STEP 4: PAYMENT ═══════════════════════════════════════ -->
<?php
$base  = (int)$selPkg['price'];
$fee   = (int)round($base * SERVICE_TAX_RATE);
$tax   = (int)round(($base + $fee) * TAX_RATE);
$total = $base + $fee + $tax;
?>
<div style="padding:20px 20px 100px">
  <div style="text-align:center;margin-bottom:20px">
    <div style="font-size:12px;color:#9B8B7E;font-weight:500">Total Payment</div>
    <div style="font-size:28px;font-weight:900;color:#1A1108"><?= formatRupiah($total) ?></div>
  </div>
  <div style="background:#FFF8F4;border-radius:16px;padding:14px;margin-bottom:14px;border:1.5px solid #F5EAE0">
    <div style="font-size:11px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">Booking Summary</div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px"><span style="color:#9B8B7E">Service</span><span style="font-weight:600"><?= htmlspecialchars($selPkg['name']) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px"><span style="color:#9B8B7E">Groomer</span><span style="font-weight:600"><?= htmlspecialchars($selGrm['name']) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px"><span style="color:#9B8B7E">Date &amp; Time</span><span style="font-weight:600"><?= htmlspecialchars($selDate) ?> · <?= htmlspecialchars($selTime) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px"><span style="color:#9B8B7E">Pet</span><span style="font-weight:600"><?= htmlspecialchars($selPet) ?></span></div>
    <div style="border-top:1px solid #EDE4DA;margin-top:8px;padding-top:8px">
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E;margin-bottom:3px"><span>Base Price</span><span><?= formatRupiah($base) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E;margin-bottom:3px"><span>Service Fee (5%)</span><span><?= formatRupiah($fee) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E"><span>Tax (11%)</span><span><?= formatRupiah($tax) ?></span></div>
    </div>
  </div>
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:14px;font-weight:700;margin-bottom:14px">Payment Method</div>
    <div style="font-size:12px;font-weight:600;color:#9B8B7E;margin-bottom:8px">E-Wallet</div>
    <?php foreach ($PAYMENT_METHODS['ewallet'] as $i=>$pm): ?>
    <label style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid #F5EAE0;cursor:pointer">
      <input type="radio" name="pay_method_sel" value="<?= $pm['id'] ?>" <?= $i===0?'checked':'' ?> style="accent-color:#E8742A" onchange="document.getElementById('pmHidden').value=this.value">
      <span style="font-size:13px;font-weight:600;color:#1A1108;text-transform:uppercase"><?= htmlspecialchars($pm['name']) ?></span>
    </label>
    <?php endforeach; ?>
    <div style="font-size:12px;font-weight:600;color:#9B8B7E;margin:12px 0 8px">Virtual Account</div>
    <?php foreach ($PAYMENT_METHODS['virtual_account'] as $pm): ?>
    <label style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid #F5EAE0;cursor:pointer">
      <input type="radio" name="pay_method_sel" value="<?= $pm['id'] ?>" style="accent-color:#E8742A" onchange="document.getElementById('pmHidden').value=this.value">
      <span style="font-size:13px;font-weight:600;color:#1A1108"><?= htmlspecialchars($pm['name']) ?></span>
    </label>
    <?php endforeach; ?>
  </div>
  <form method="POST" action="">
    <?= csrfField() ?>
    <input type="hidden" name="action"      value="create_grooming">
    <input type="hidden" name="groomer_id"  value="<?= $selGid ?>">
    <input type="hidden" name="package_id"  value="<?= $selPid ?>">
    <input type="hidden" name="date"        value="<?= htmlspecialchars($selDate) ?>">
    <input type="hidden" name="time"        value="<?= htmlspecialchars($selTime) ?>">
    <input type="hidden" name="pet_name"    value="<?= htmlspecialchars($selPet) ?>">
    <input type="hidden" name="pay_method"  id="pmHidden" value="qris">
    <button type="submit" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer;box-shadow:0 4px 16px rgba(232,116,42,.30)">
      Confirm Booking →
    </button>
  </form>
</div>

<?php elseif ($step === 3 && $selGrm): ?>
<!-- ══ STEP 3: DATE / TIME / PET ════════════════════════════ -->
<?php $pkg3 = $selPkg; ?>
<div style="padding:20px 20px 100px">
  <h2 style="font-size:20px;font-weight:800;color:#1A1108;margin-bottom:4px">Select Date &amp; Time</h2>
  <p style="font-size:12px;color:#9B8B7E;margin-bottom:20px"><?= htmlspecialchars($selGrm['name']) ?><?= $pkg3 ? ' · '.htmlspecialchars($pkg3['name']) : '' ?></p>
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
      <button type="button" onclick="prevMonth()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#9B8B7E;padding:4px">‹</button>
      <div id="calLabel" style="font-size:14px;font-weight:700;color:#1A1108"></div>
      <button type="button" onclick="nextMonth()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#9B8B7E;padding:4px">›</button>
    </div>
    <div id="calGrid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;text-align:center;font-size:12px"></div>
  </div>
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;color:#1A1108;margin-bottom:12px">Select Time</div>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px">
      <?php foreach ($timeSlotsArr as $ts): ?>
      <button type="button" class="ts-btn" data-t="<?= $ts ?>"
        style="padding:8px 4px;border-radius:10px;border:1.5px solid #EDE4DA;background:#fff;font-size:12px;font-weight:600;font-family:'Poppins',sans-serif;cursor:pointer;transition:.2s;color:#6B5B4E"
        onclick="selTime(this,'<?= $ts ?>')">
        <?= $ts ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <label style="font-size:12px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:8px">Pet Name</label>
    <input type="text" id="petIn" placeholder="Nama anjing kamu..."
      style="width:100%;padding:12px 16px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:14px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box"
      onfocus="this.style.borderColor='#E8742A'" onblur="this.style.borderColor='#EDE4DA'">
  </div>
  <button type="button" onclick="goStep4()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Review Booking →</button>
</div>
<script>
var selD='',selT='',cy=<?= (int)date('Y') ?>,cm=<?= (int)date('n')-1 ?>;
var months=['January','February','March','April','May','June','July','August','September','October','November','December'];
renderCal();
function renderCal(){
  document.getElementById('calLabel').textContent=months[cm]+' '+cy;
  var g=document.getElementById('calGrid');g.innerHTML='';
  ['S','M','T','W','T','F','S'].forEach(function(d){var e=document.createElement('div');e.textContent=d;e.style.cssText='font-weight:700;color:#C4B4A8;padding:4px 0;font-size:10px';g.appendChild(e);});
  var f=new Date(cy,cm,1).getDay(),nd=new Date(cy,cm+1,0).getDate(),tod=new Date();tod.setHours(0,0,0,0);
  for(var i=0;i<f;i++){g.appendChild(document.createElement('div'));}
  for(var d=1;d<=nd;d++){
    (function(day){
      var dt=new Date(cy,cm,day);
      var ds=cy+'-'+(String(cm+1).padStart(2,'0'))+'-'+(String(day).padStart(2,'0'));
      var el=document.createElement('div');el.textContent=day;
      var past=dt<tod;
      el.style.cssText='padding:6px 2px;border-radius:8px;cursor:'+(past?'default':'pointer')+';font-size:12px;font-weight:600;color:'+(past?'#D0C8C0':'#1A1108');
      if(ds===selD){el.style.background='#E8742A';el.style.color='#fff';}
      if(!past)el.onclick=function(){selD=ds;renderCal();};
      g.appendChild(el);
    })(d);
  }
}
function prevMonth(){cm--;if(cm<0){cm=11;cy--;}renderCal();}
function nextMonth(){cm++;if(cm>11){cm=0;cy++;}renderCal();}
function selTime(btn,t){selT=t;document.querySelectorAll('.ts-btn').forEach(function(b){b.style.background='#fff';b.style.borderColor='#EDE4DA';b.style.color='#6B5B4E';});btn.style.background='#E8742A';btn.style.borderColor='#E8742A';btn.style.color='#fff';}
function goStep4(){
  var pet=document.getElementById('petIn').value.trim();
  if(!selD){alert('Pilih tanggal terlebih dahulu.');return;}
  if(!selT){alert('Pilih waktu terlebih dahulu.');return;}
  if(!pet){alert('Masukkan nama anjing kamu.');return;}
  window.location.href='<?= APP_URL ?>/services/grooming.php?step=4&groomer=<?= $selGid ?>&pkg=<?= $selPid ?>&date='+encodeURIComponent(selD)+'&time='+encodeURIComponent(selT)+'&pet='+encodeURIComponent(pet);
}
</script>

<?php elseif ($step === 2 && $selGid): ?>
<!-- ══ STEP 2: SELECT PACKAGE ═══════════════════════════════ -->
<div style="padding:20px 20px 100px">
  <?php if ($selGrm): ?>
  <div style="display:flex;align-items:center;gap:12px;padding:14px;background:#FFF8F4;border-radius:16px;margin-bottom:20px;border:1.5px solid #F5EAE0">
    <img src="<?= APP_URL ?>/<?= htmlspecialchars($selGrm['photo']??'') ?>" style="width:50px;height:50px;border-radius:50%;object-fit:cover;border:2px solid #F5EAE0" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($selGrm['name']) ?>&background=E8742A&color=fff&size=50'">
    <div><div style="font-size:14px;font-weight:700;color:#1A1108"><?= htmlspecialchars($selGrm['name']) ?></div><div style="font-size:11px;color:#9B8B7E"><?= htmlspecialchars($selGrm['experience']??'') ?></div></div>
  </div>
  <?php endif; ?>
  <h2 style="font-size:20px;font-weight:800;color:#1A1108;margin-bottom:4px">Select Package</h2>
  <p style="font-size:12px;color:#9B8B7E;margin-bottom:16px">Choose the grooming service for your pet</p>
  <div style="display:flex;flex-direction:column;gap:10px">
    <?php foreach ($packages as $pkg): ?>
    <a href="<?= APP_URL ?>/services/grooming.php?step=3&groomer=<?= $selGid ?>&pkg=<?= $pkg['id'] ?>"
       style="display:flex;align-items:center;gap:14px;padding:16px;background:#fff;border-radius:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);border:1.5px solid <?= ($pkg['is_popular']??false)?'#E8742A':'#F5EAE0' ?>;text-decoration:none;position:relative;transition:.2s"
       onmouseover="this.style.borderColor='#E8742A'" onmouseout="this.style.borderColor='<?= ($pkg['is_popular']??false)?'#E8742A':'#F5EAE0' ?>'">
      <?php if ($pkg['is_popular']??false): ?><span style="position:absolute;top:-8px;left:14px;background:#E8742A;color:#fff;font-size:9px;font-weight:700;padding:2px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px">Popular</span><?php endif; ?>
      <div style="width:44px;height:44px;background:#FFF3E6;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0">✂️</div>
      <div style="flex:1">
        <div style="font-size:14px;font-weight:700;color:#1A1108"><?= htmlspecialchars($pkg['name']) ?></div>
        <div style="font-size:11px;color:#9B8B7E"><?= htmlspecialchars(mb_substr($pkg['description']??'',0,50)) ?></div>
        <div style="font-size:10px;color:#C4B4A8;margin-top:2px">⏱ <?= $pkg['duration_min']??60 ?>–<?= $pkg['duration_max']??90 ?> mins</div>
      </div>
      <div style="font-size:14px;font-weight:800;color:#E8742A;flex-shrink:0"><?= formatRupiah((int)$pkg['price']) ?></div>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<?php else: ?>
<!-- ══ STEP 1: MENU + SELECT STYLIST ════════════════════════ -->
<div style="padding:20px 20px 100px">
  <div style="background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px">
    <div style="position:relative;height:160px">
      <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=600&q=80" style="width:100%;height:100%;object-fit:cover" alt="Grooming">
      <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.7) 0%,transparent 60%);padding:16px;display:flex;flex-direction:column;justify-content:flex-end">
        <span style="background:#E8742A;color:#fff;font-size:9px;font-weight:700;padding:2px 10px;border-radius:20px;width:fit-content;text-transform:uppercase;margin-bottom:6px">Popular Choice</span>
        <span style="font-size:20px;font-weight:900;color:#fff;text-transform:lowercase">Full Grooming</span>
        <span style="font-size:11px;color:rgba(255,255,255,.8)">⏱ 120–180 min &nbsp; 💰 From <?= formatRupiah(550000) ?></span>
      </div>
    </div>
    <div style="padding:16px">
      <?php foreach (array_slice($packages,0,3) as $qp): ?>
      <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #F5EAE0">
        <div style="width:36px;height:36px;background:#FFF3E6;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px">✂️</div>
        <div style="flex:1">
          <div style="font-size:13px;font-weight:600;color:#1A1108"><?= htmlspecialchars($qp['name']) ?></div>
          <div style="font-size:10px;color:#C4B4A8">⏱ <?= $qp['duration_min']??60 ?>–<?= $qp['duration_max']??90 ?> mins</div>
        </div>
        <div style="font-size:13px;font-weight:700;color:#E8742A"><?= formatRupiah((int)$qp['price']) ?></div>
      </div>
      <?php endforeach; ?>
      <a href="<?= APP_URL ?>/services/grooming.php?step=2&groomer=0" style="display:block;background:#E8742A;color:#fff;padding:13px;border-radius:12px;font-size:14px;font-weight:700;text-align:center;text-decoration:none;margin-top:12px">📅 Book an Appointment</a>
    </div>
  </div>

  <h2 style="font-size:20px;font-weight:800;color:#1A1108;margin-bottom:4px">Select Stylist</h2>
  <p style="font-size:12px;color:#9B8B7E;margin-bottom:16px">Find the perfect professional for your pet.</p>
  <div style="display:flex;flex-direction:column;gap:12px">
    <?php foreach ($groomers as $gr):
      $specs = is_array($gr['specialties']) ? $gr['specialties'] : json_decode($gr['specialties']??'[]',true);
    ?>
    <div style="background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1.5px solid #F5EAE0">
      <div style="height:140px;overflow:hidden;position:relative">
        <img src="<?= APP_URL ?>/<?= htmlspecialchars($gr['photo']??'') ?>" style="width:100%;height:100%;object-fit:cover" onerror="this.src='https://images.unsplash.com/photo-1601758124510-52d02ddb7cbd?w=400&q=80'" alt="">
        <div style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,.5);color:#F5A623;font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px">★ <?= number_format((float)$gr['rating'],1) ?></div>
      </div>
      <div style="padding:14px">
        <div style="font-size:15px;font-weight:800;color:#1A1108;margin-bottom:2px"><?= htmlspecialchars($gr['name']) ?></div>
        <div style="font-size:11px;color:#9B8B7E;margin-bottom:8px"><?= htmlspecialchars($gr['experience']??'') ?></div>
        <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:12px">
          <?php foreach ($specs as $sp): ?>
          <span style="background:#F5EAE0;color:#6B5B4E;font-size:9px;font-weight:700;padding:2px 8px;border-radius:20px;text-transform:uppercase"><?= htmlspecialchars($sp) ?></span>
          <?php endforeach; ?>
        </div>
        <a href="<?= APP_URL ?>/services/grooming.php?step=2&groomer=<?= $gr['id'] ?>" style="display:block;background:#E8742A;color:#fff;padding:11px;border-radius:12px;font-size:13px;font-weight:700;text-align:center;text-decoration:none">
          Book <?= htmlspecialchars(explode(' ',$gr['name'])[0]) ?>
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__.'/../components/navbar.php'; ?>
</div>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
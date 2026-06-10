<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user    = getCurrentCustomer();
// Dummy walking durations (no DB)
$durations = [
    ['id'=>1,'minutes'=>30,'price'=>30000,'description'=>'Easy Walk'],
    ['id'=>2,'minutes'=>60,'price'=>50000,'description'=>'More Active'],
    ['id'=>3,'minutes'=>90,'price'=>70000,'description'=>'Walks & Play'],
];
$trackingId = getParam('tracking');
$step    = getInt('step', 1);
global $PAYMENT_METHODS;

if (isPost() && isset($_POST['action']) && $_POST['action'] === 'create_walking') {
    requireCsrf();
    $durId    = postInt('duration_id');
    $pickup   = sanitizeString(postParam('pickup'));
    $dest     = sanitizeString(postParam('destination'));
    $schedule = postParam('schedule') ?: 'now';
    $petName  = sanitizeString(postParam('pet_name'));
    // Find duration from dummy array
$dur = null;
foreach ($durations as $_d) { if ((int)$_d['id'] === $durId) { $dur = $_d; break; } }

    if ($dur && $pickup && $petName) {
        $base  = (int)$dur['price'];
        $fee   = (int)round($base*SERVICE_TAX_RATE);
        $tax   = (int)round(($base+$fee)*TAX_RATE);
        $total = $base+$fee+$tax;
        $bid = generateOrderId('WLK');
        $bookingArr = [
            'user_id'       => $user['id'],
            'service_type'  => 'walking',
            'pet_name'      => $petName,
            'duration_id'   => $durId,
            'pickup_address'=> $pickup,
            'destination'   => $dest,
            'booking_date'  => date('Y-m-d'),
            'booking_time'  => date('H:i'),
            'status'        => 'confirmed',
            'base_price'    => $base,
            'service_fee'   => $fee,
            'tax_amount'    => $tax,
            'total_amount'  => $total,
        ];
        setBookingSession('walking_confirm', array_merge($bookingArr, ['order_id'=>$bid]));
        setFlash('success','Walking booking berhasil! ID: '.$bid);
        header('Location:'.APP_URL.'/services/walking.php?step=4&booking='.urlencode($bid));
        exit;
    }
    setFlash('error','Data tidak lengkap.');
}

$bookingData = null;
$bid2 = getParam('booking');
if ($bid2) {
    $bookingData = getBookingSession('walking_confirm');
    if (!$bookingData) {
        $bookingData = ['pet_name'=>'Max','total_amount'=>58500,'order_id'=>$bid2,
            'base_price'=>50000,'service_fee'=>2500,'tax_amount'=>6000];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
  <title>Pet Walking — PawCare</title>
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
  <a href="<?= $step>1 ? APP_URL.'/services/walking.php?step='.($step-1) : APP_URL.'/customer/home.php' ?>" class="back-btn">←</a>
  <h2 style="color:#E8742A">Pet Walking</h2>
  <div style="width:36px"></div>
</header>

<?php if ($trackingId): ?>
<!-- ── TRACKING ─────────────────────────────────────── -->
<div style="padding:20px">
  <!-- Finding walker loader -->
  <div style="background:#fff;border-radius:20px;padding:24px;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:16px">
    <div style="position:relative;width:80px;height:80px;margin:0 auto 16px">
      <div style="width:80px;height:80px;border-radius:50%;border:3px solid #F5EAE0;border-top-color:#E8742A;animation:spin 1s linear infinite"></div>
      <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:28px">🦮</div>
    </div>
    <div style="font-size:15px;font-weight:700;color:#E8742A;margin-bottom:4px">Finding the nearest walker for your pet</div>
    <div style="font-size:12px;color:#9B8B7E">Hang tight! We're matching you with the best walker in Melody Park.</div>
    <button style="margin-top:16px;background:#FFF0E6;border:1.5px solid #FDDCCC;color:#E8742A;border-radius:20px;padding:8px 20px;font-size:13px;font-weight:600;font-family:'Poppins',sans-serif;cursor:pointer" onclick="window.location.href='<?= APP_URL ?>/customer/bookings.php'">✕ Cancel</button>
  </div>

  <!-- Walk progress (mock active) -->
  <div style="background:#fff;border-radius:20px;padding:16px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:16px">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
      <img src="https://ui-avatars.com/api/?name=Walker&background=E8742A&color=fff&size=40" style="width:40px;height:40px;border-radius:50%">
      <div style="flex:1"><div style="font-size:13px;font-weight:700">Pet Walking · Max</div><div style="font-size:10px;color:#9B8B7E">Order ID: WLK12345</div></div>
      <span style="background:#D4EDDA;color:#155724;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px">Walking</span>
    </div>
    <?php foreach ([['Walker Assigned','08:05 AM',true],['Pet Picked Up','08:10 AM',true],['Walking Started','08:15 AM',true],['Walking In Progress','08:25 AM',false,true],['Returning Home','08:45 AM',false],['Completed','09:05 AM',false]] as $wrow):
    $l = $wrow[0]; $t = $wrow[1]; $done = isset($wrow[2]) ? $wrow[2] : false; $active = isset($wrow[3]) ? $wrow[3] : false; ?>
    <div style="display:flex;gap:12px;padding:6px 0">
      <div style="width:16px;height:16px;border-radius:50%;background:<?= $done?'#22c55e':($active?'#E8742A':'#E0D8D0') ?>;flex-shrink:0;display:flex;align-items:center;justify-content:center;margin-top:2px">
        <?php if($done):?><span style="color:#fff;font-size:8px;font-weight:700">✓</span><?php endif;?>
      </div>
      <div><div style="font-size:12px;font-weight:<?= $done||$active?'700':'500' ?>;color:<?= $done||$active?'#1A1108':'#C4B4A8' ?>"><?= $l ?></div><div style="font-size:10px;color:#9B8B7E"><?= $t ?></div></div>
    </div>
    <?php endforeach; ?>
    <!-- Map placeholder -->
    <div style="background:linear-gradient(135deg,#e8f4e8,#d4ecd4);border-radius:12px;height:120px;margin-top:12px;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:4px">
      <div style="font-size:24px">🗺️</div>
      <div style="font-size:12px;color:#555;font-weight:600">Melody Park · 1.8km</div>
    </div>
    <div style="display:flex;justify-content:space-around;margin-top:12px;padding-top:12px;border-top:1px solid #F5EAE0">
      <div style="text-align:center"><div style="font-size:15px;font-weight:800;color:#1A1108">1.8</div><div style="font-size:10px;color:#9B8B7E">KM</div></div>
      <div style="text-align:center"><div style="font-size:15px;font-weight:800;color:#1A1108">28</div><div style="font-size:10px;color:#9B8B7E">MIN</div></div>
      <div style="text-align:center"><div style="font-size:15px;font-weight:800;color:#1A1108">3,200</div><div style="font-size:10px;color:#9B8B7E">Steps</div></div>
    </div>
  </div>
</div>

<?php elseif ($step===4 && $bookingData): ?>
<!-- ── SUCCESS ──────────────────────────────────────────── -->
<div style="padding:24px;text-align:center">
  <div style="font-size:72px;margin-bottom:12px">🎉</div>
  <h2 style="font-size:22px;font-weight:900;color:#1A1108;margin-bottom:6px">Walk completed successfully!</h2>
  <p style="font-size:13px;color:#9B8B7E;margin-bottom:24px">Your pet had a great time. How was your experience?</p>
  <!-- Star rating -->
  <div style="display:flex;justify-content:center;gap:8px;margin-bottom:8px" id="starRow">
    <?php for($i=1;$i<=5;$i++): ?><span onclick="rateStar(<?=$i?>)" style="font-size:32px;cursor:pointer;color:#E0D8D0" data-val="<?=$i?>">★</span><?php endfor; ?>
  </div>
  <p style="font-size:12px;color:#E8742A;font-weight:600;margin-bottom:20px">Select a rating to continue</p>
  <textarea id="reviewBox" placeholder="Share your experience..." style="width:100%;min-height:80px;border:1.5px solid #EDE4DA;border-radius:12px;padding:12px;font-family:'Poppins',sans-serif;font-size:13px;resize:none;outline:none;box-sizing:border-box;margin-bottom:16px"></textarea>
  <button onclick="submitReview()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:14px;font-size:14px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer;margin-bottom:10px">Submit Review</button>
  <a href="<?= APP_URL ?>/customer/home.php" style="color:#9B8B7E;font-size:13px">Back to Home</a>
</div>
<script>
var selRating=0;
function rateStar(n){selRating=n;document.querySelectorAll('#starRow span').forEach(function(s,i){s.style.color=i<n?'#F5A623':'#E0D8D0';});}
function submitReview(){if(!selRating){alert('Pilih rating dulu.');return;}window.location.href='<?= APP_URL ?>/customer/home.php';}
</script>

<?php elseif ($step===3): ?>
<!-- ── STEP 3: PAYMENT ──────────────────────────────────── -->
<?php
$durId = getInt('dur');
// Find duration from dummy array
$dur = null;
foreach ($durations as $_d) { if ((int)$_d['id'] === $durId) { $dur = $_d; break; } }
$pu    = getParam('pickup');
$dst   = getParam('dest');
$pet   = getParam('pet');
$sch   = getParam('sch','now');
$base  = (int)($dur['price']??50000);
$fee   = (int)round($base*SERVICE_TAX_RATE);
$tax   = (int)round(($base+$fee)*TAX_RATE);
$total = $base+$fee+$tax;
?>
<div style="padding:20px;padding-bottom:100px">
  <div style="text-align:center;margin-bottom:20px"><div style="font-size:12px;color:#9B8B7E">Total Payment</div><div style="font-size:28px;font-weight:900;color:#1A1108"><?= formatRupiah($total) ?></div></div>
  <!-- Summary -->
  <div style="background:#FFF8F4;border-radius:16px;padding:14px;margin-bottom:16px;border:1.5px solid #F5EAE0">
    <div style="font-size:11px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">Summary</div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Pick Up Location</span><span style="font-weight:600"><?= htmlspecialchars($pu) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Walking Area</span><span style="font-weight:600"><?= htmlspecialchars($dst) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Duration</span><span style="font-weight:600"><?= ($dur['minutes']??60) ?> minutes</span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Schedule</span><span style="font-weight:600"><?= ucfirst($sch) ?></span></div>
    <div style="border-top:1px solid #EDE4DA;margin-top:8px;padding-top:8px">
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E;margin-bottom:3px"><span>Service Fee (5%)</span><span><?= formatRupiah($fee) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E"><span>Tax (11%)</span><span><?= formatRupiah($tax) ?></span></div>
    </div>
  </div>
  <!-- What's included -->
  <div style="background:#fff;border-radius:16px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;margin-bottom:12px">What's Included</div>
    <div style="display:flex;gap:14px">
      <div style="text-align:center"><div style="font-size:24px;margin-bottom:4px">🦮</div><div style="font-size:9px;font-weight:700;color:#9B8B7E;text-transform:uppercase">Leash &amp; Safety Gear</div></div>
      <div style="text-align:center"><div style="font-size:24px;margin-bottom:4px">📸</div><div style="font-size:9px;font-weight:700;color:#9B8B7E;text-transform:uppercase">Photo Update</div></div>
    </div>
  </div>
  <!-- Payment methods -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;margin-bottom:12px">Payment Method</div>
    <?php foreach ($PAYMENT_METHODS['ewallet'] as $pm): ?>
    <label style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #F5EAE0;cursor:pointer">
      <input type="radio" name="pm" value="<?= $pm['id'] ?>" style="accent-color:#E8742A">
      <span style="font-size:13px;font-weight:600;text-transform:uppercase"><?= $pm['name'] ?></span>
    </label>
    <?php endforeach; ?>
    <?php foreach ($PAYMENT_METHODS['virtual_account'] as $pm): ?>
    <label style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #F5EAE0;cursor:pointer">
      <input type="radio" name="pm" value="<?= $pm['id'] ?>" style="accent-color:#E8742A">
      <span style="font-size:13px;font-weight:600"><?= $pm['name'] ?></span>
    </label>
    <?php endforeach; ?>
  </div>
  <form method="POST" action="">
    <?= csrfField() ?>
    <input type="hidden" name="action"      value="create_walking">
    <input type="hidden" name="duration_id" value="<?= $durId ?>">
    <input type="hidden" name="pickup"      value="<?= htmlspecialchars($pu) ?>">
    <input type="hidden" name="destination" value="<?= htmlspecialchars($dst) ?>">
    <input type="hidden" name="pet_name"    value="<?= htmlspecialchars($pet) ?>">
    <input type="hidden" name="schedule"    value="<?= htmlspecialchars($sch) ?>">
    <button type="submit" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Confirm Booking →</button>
  </form>
</div>

<?php else: ?>
<!-- ── STEP 1+2: WALKING FORM ────────────────────────────── -->
<div style="padding:20px;padding-bottom:100px">
  <div style="background:#FFF8F4;border-radius:20px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px">
    <div style="height:140px;overflow:hidden">
      <img src="https://images.unsplash.com/photo-1601758125946-6ec2ef64daf8?w=600&q=80" style="width:100%;height:100%;object-fit:cover" alt="Walking">
    </div>
    <div style="padding:16px">
      <h2 style="font-size:20px;font-weight:900;color:#1A1108;line-height:1.2;margin-bottom:4px">Safe and happy walks for your beloved pets, anytime.</h2>
      <p style="font-size:12px;color:#9B8B7E">Find a reliable dog walker for your pet!</p>
    </div>
  </div>

  <!-- Location inputs -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;color:#1A1108;margin-bottom:12px">Where do you want to walk?</div>
    <div style="position:relative;margin-bottom:10px">
      <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px">📍</span>
      <input id="pickupInput" type="text" placeholder="Pick-up location" value="Home"
        style="width:100%;padding:11px 12px 11px 36px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
    </div>
    <div style="position:relative">
      <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px">🏁</span>
      <input id="destInput" type="text" placeholder="Walking destination" value="Melody Park"
        style="width:100%;padding:11px 12px 11px 36px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
    </div>
  </div>

  <!-- Schedule -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;color:#1A1108;margin-bottom:12px">When do you want to walk?</div>
    <div style="display:flex;gap:8px">
      <?php foreach (['Now','Later','Choose Date'] as $sch): ?>
        <button class="sch-btn" data-sch="<?= strtolower(str_replace(' ','_',$sch)) ?>"
          style="flex:1;padding:9px 4px;border-radius:20px;border:1.5px solid #EDE4DA;background:#fff;font-size:12px;font-weight:600;font-family:'Poppins',sans-serif;cursor:pointer;transition:.2s;color:#6B5B4E"
          onclick="selSchedule(this,'<?= strtolower(str_replace(' ','_',$sch)) ?>')"><?= $sch ?></button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Duration -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <div style="font-size:13px;font-weight:700;color:#1A1108;margin-bottom:12px">Choose Duration</div>
    <div style="display:flex;gap:10px">
      <?php foreach ($durations as $dur): ?>
      <button class="dur-btn" data-dur="<?= $dur['id'] ?>" data-price="<?= $dur['price'] ?>"
        style="flex:1;padding:14px 8px;border-radius:16px;border:1.5px solid #EDE4DA;background:#fff;cursor:pointer;transition:.2s;text-align:center;display:flex;flex-direction:column;align-items:center;gap:4px"
        onclick="selDuration(this)">
        <span style="font-size:20px">🐕</span>
        <span style="font-size:11px;font-weight:700;color:#1A1108"><?= $dur['minutes'] ?> MINUTES</span>
        <span style="font-size:12px;font-weight:800;color:#E8742A"><?= formatRupiah((int)$dur['price']) ?></span>
        <span style="font-size:9px;color:#9B8B7E"><?= htmlspecialchars($dur['description']) ?></span>
      </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Pet name -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <label style="font-size:12px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:8px">Pet Name</label>
    <input id="petNameW" type="text" placeholder="Nama anjing kamu..."
      style="width:100%;padding:12px 16px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
  </div>

  <button onclick="goWalkReview()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Review Booking →</button>
</div>

<script>
var selSch='now', selDurId=null;
function selSchedule(btn,s){
  selSch=s;
  document.querySelectorAll('.sch-btn').forEach(function(b){b.style.background='#fff';b.style.borderColor='#EDE4DA';b.style.color='#6B5B4E';});
  btn.style.background='#E8742A';btn.style.borderColor='#E8742A';btn.style.color='#fff';
}
function selDuration(btn){
  selDurId=btn.dataset.dur;
  document.querySelectorAll('.dur-btn').forEach(function(b){b.style.background='#fff';b.style.borderColor='#EDE4DA';});
  btn.style.background='#FFF3E6';btn.style.borderColor='#E8742A';
}
function goWalkReview(){
  var pu=document.getElementById('pickupInput').value.trim();
  var dst=document.getElementById('destInput').value.trim();
  var pet=document.getElementById('petNameW').value.trim();
  if(!pu||!dst){alert('Masukkan lokasi pickup dan destinasi.');return;}
  if(!selDurId){alert('Pilih durasi walking.');return;}
  if(!pet){alert('Masukkan nama anjing kamu.');return;}
  window.location.href='<?= APP_URL ?>/services/walking.php?step=3'
    +'&dur='+selDurId+'&pickup='+encodeURIComponent(pu)
    +'&dest='+encodeURIComponent(dst)+'&pet='+encodeURIComponent(pet)
    +'&sch='+selSch;
}
// Auto-select first schedule button
document.addEventListener('DOMContentLoaded',function(){
  var btn=document.querySelector('.sch-btn');if(btn)selSchedule(btn,'now');
});
</script>
<?php endif; ?>

<?php $activePage='bookings'; require_once __DIR__.'/../components/navbar.php'; ?>
</div>
<style>@keyframes spin{to{transform:rotate(360deg)}}</style>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
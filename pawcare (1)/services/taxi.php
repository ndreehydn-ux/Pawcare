<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user     = getCurrentCustomer();
$services = getAllTaxiServices();
$drivers  = getAllDrivers();
$step     = getInt('step', 1);
$trackingId = getParam('tracking');
global $PAYMENT_METHODS;

// Taxi location suggestions (fallback jika tidak ada di config)
$TAXI_LOCATIONS = $TAXI_LOCATIONS ?? [
    ['name'=>'PawCare Grooming Salon','address'=>'Jl. Pet Care No.10, Menteng, Jakarta Pusat'],
    ['name'=>'RSUH Pet Hospital','address'=>'Jl. Salemba Raya No.5, Senen, Jakarta Pusat'],
    ['name'=>'Taman Safari Indonesia','address'=>'Jl. Raya Puncak No.601, Cisarua, Bogor'],
    ['name'=>'Pet Kingdom Mall Kelapa Gading','address'=>'Jl. Kelapa Gading Boulevard, Jakarta Utara'],
    ['name'=>'Bandara Soekarno-Hatta','address'=>'Jl. Raya Bandara Soetta, Tangerang, Banten'],
];

if (isPost() && postParam('action') === 'create_taxi') {
    requireCsrf();
    $svcId  = postInt('service_id');
    $pickup = sanitizeString(postParam('pickup'));
    $dest   = sanitizeString(postParam('destination'));
    $petName= sanitizeString(postParam('pet_name'));
    $svc    = dbRow("SELECT * FROM taxi_services WHERE id=?",[$svcId]);

    if ($svc && $pickup && $petName) {
        $base  = (int)$svc['price'];
        $fee   = (int)round($base*SERVICE_TAX_RATE);
        $tax   = (int)round(($base+$fee)*TAX_RATE);
        $total = $base+$fee+$tax;
        $bid   = createBooking([
            'user_id'         => $user['id'],
            'service_type'    => 'taxi',
            'pet_name'        => $petName,
            'taxi_service_id' => $svcId,
            'pickup_address'  => $pickup,
            'destination'     => $dest,
            'booking_date'    => date('Y-m-d'),
            'booking_time'    => date('H:i'),
            'status'          => 'confirmed',
            'base_price'      => $base,
            'service_fee'     => $fee,
            'tax_amount'      => $tax,
            'total_amount'    => $total,
        ]);
        setFlash('success','Taxi booking berhasil! ID: '.$bid);
        header('Location:'.APP_URL.'/services/taxi.php?step=4&booking='.urlencode($bid));
        exit;
    }
    setFlash('error','Data tidak lengkap.');
}

$bookingData = null;
if (getParam('booking')) $bookingData = getBookingById(getParam('booking'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
  <title>Pet Taxi — PawCare</title>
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
  <a href="<?= $step>1&&!$trackingId ? APP_URL.'/services/taxi.php?step='.($step-1) : APP_URL.'/customer/home.php' ?>" class="back-btn">←</a>
  <h2 style="color:#E8742A">Pet Taxi</h2>
  <div style="width:36px"></div>
</header>

<?php if ($trackingId): ?>
<!-- ── LIVE TRACKING ─────────────────────────────────────── -->
<div style="padding:20px">
  <!-- Finding driver -->
  <div style="background:#fff;border-radius:20px;padding:24px;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:16px">
    <div style="position:relative;width:80px;height:80px;margin:0 auto 14px">
      <div style="width:80px;height:80px;border-radius:50%;border:3px solid #F5EAE0;border-top-color:#E8742A;animation:spin 1s linear infinite"></div>
      <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:28px">🚗</div>
    </div>
    <div style="font-size:15px;font-weight:700;color:#E8742A;margin-bottom:4px">Finding nearby drivers...</div>
    <div style="font-size:12px;color:#9B8B7E">Connecting you with the best driver for your pet.</div>
    <button style="margin-top:16px;background:#FFF0E6;border:1.5px solid #FDDCCC;color:#E8742A;border-radius:20px;padding:8px 20px;font-size:13px;font-weight:600;font-family:'Poppins',sans-serif;cursor:pointer">✕ Cancel</button>
  </div>
  <!-- Map -->
  <div style="background:linear-gradient(135deg,#e8f4e8,#d4ecd4);border-radius:16px;height:200px;display:flex;align-items:center;justify-content:center;margin-bottom:16px;position:relative">
    <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:6px">
      <div style="font-size:36px">🗺️</div>
      <div style="background:rgba(0,0,0,.6);color:#fff;font-size:12px;font-weight:600;padding:6px 14px;border-radius:20px">Live Map Tracking</div>
    </div>
    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%)">
      <div style="width:36px;height:36px;background:#E8742A;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;box-shadow:0 4px 12px rgba(232,116,42,.5);animation:pulseDot 2s infinite">🚗</div>
    </div>
  </div>
</div>

<?php elseif ($step===4 && $bookingData): ?>
<!-- ── SUCCESS ──────────────────────────────────────────── -->
<div style="padding:24px;text-align:center">
  <div style="font-size:64px;margin:20px 0 16px">✅</div>
  <h2 style="font-size:22px;font-weight:900;color:#1A1108;margin-bottom:6px">Booking Successful!</h2>
  <p style="font-size:13px;color:#9B8B7E;margin-bottom:20px">Your driver will arrive in 5 minutes. Get Buddy ready for the trip.</p>

  <!-- Assigned driver -->
  <div style="background:#fff;border-radius:20px;padding:16px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;text-align:left;display:flex;align-items:center;gap:14px">
    <img src="https://ui-avatars.com/api/?name=Kenny+Alvian&background=E8742A&color=fff&size=60" style="width:54px;height:54px;border-radius:50%">
    <div style="flex:1">
      <div style="font-size:14px;font-weight:700;color:#1A1108">Kenny Alvian</div>
      <div style="font-size:12px;color:#F5A623">★ 4.9 · Toyota Kijang Silver</div>
      <div style="font-size:11px;color:#9B8B7E;margin-top:2px">Arriving in ~5 minutes</div>
    </div>
    <a href="tel:+628123456" style="background:#FFF3E6;border:1.5px solid #F5EAE0;color:#E8742A;padding:8px 14px;border-radius:12px;font-size:12px;font-weight:700;text-decoration:none">Call</a>
  </div>

  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 12px rgba(0,0,0,.06);text-align:left;margin-bottom:20px">
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px"><span style="color:#9B8B7E">Pickup</span><span style="font-weight:600"><?= htmlspecialchars($bookingData['pickup_address'] ?? 'Jl. Melati No. 12') ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px"><span style="color:#9B8B7E">Destination</span><span style="font-weight:600"><?= htmlspecialchars($bookingData['destination'] ?? 'PawCare Salon') ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:800;color:#E8742A;margin-top:8px;padding-top:8px;border-top:1px solid #F5EAE0"><span>Total</span><span><?= formatRupiah($bookingData['total_amount']) ?></span></div>
  </div>

  <a href="<?= APP_URL ?>/customer/bookings.php" style="display:block;background:#E8742A;color:#fff;padding:15px;border-radius:14px;font-size:15px;font-weight:700;text-decoration:none;margin-bottom:10px">View Booking Details →</a>
  <a href="<?= APP_URL ?>/customer/home.php" style="color:#9B8B7E;font-size:13px">Back to Home</a>
</div>

<?php elseif ($step===3): ?>
<!-- ── STEP 3: PAYMENT ──────────────────────────────────── -->
<?php
$svcId  = getInt('svc');
$pu     = getParam('pickup');
$dst    = getParam('dest');
$pet    = getParam('pet');
$svc    = dbRow("SELECT * FROM taxi_services WHERE id=?",[$svcId]);
$base   = (int)($svc['price']??25000);
$fee    = (int)round($base*SERVICE_TAX_RATE);
$tax    = (int)round(($base+$fee)*TAX_RATE);
$total  = $base+$fee+$tax;
?>
<div style="padding:20px;padding-bottom:100px">
  <div style="text-align:center;margin-bottom:20px"><div style="font-size:12px;color:#9B8B7E">Total Payment</div><div style="font-size:28px;font-weight:900;color:#1A1108"><?= formatRupiah($total) ?></div></div>
  <div style="background:#FFF8F4;border-radius:16px;padding:14px;margin-bottom:14px;border:1.5px solid #F5EAE0">
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Service</span><span style="font-weight:600"><?= htmlspecialchars($svc['name']??'Standart') ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Pickup</span><span style="font-weight:600"><?= htmlspecialchars($pu) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Destination</span><span style="font-weight:600"><?= htmlspecialchars($dst) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span style="color:#9B8B7E">Pet</span><span style="font-weight:600"><?= htmlspecialchars($pet) ?></span></div>
    <div style="border-top:1px solid #EDE4DA;margin-top:8px;padding-top:8px">
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E;margin-bottom:3px"><span>Service Fee</span><span><?= formatRupiah($fee) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:11px;color:#9B8B7E"><span>Tax (11%)</span><span><?= formatRupiah($tax) ?></span></div>
    </div>
  </div>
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
    <input type="hidden" name="action"      value="create_taxi">
    <input type="hidden" name="service_id"  value="<?= $svcId ?>">
    <input type="hidden" name="pickup"      value="<?= htmlspecialchars($pu) ?>">
    <input type="hidden" name="destination" value="<?= htmlspecialchars($dst) ?>">
    <input type="hidden" name="pet_name"    value="<?= htmlspecialchars($pet) ?>">
    <button type="submit" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Next →</button>
  </form>
</div>

<?php else: ?>
<!-- ── STEP 1+2: TAXI FORM ─────────────────────────────── -->
<div style="padding:20px;padding-bottom:100px">

  <!-- Location permission card -->
  <div style="background:#fff;border-radius:20px;padding:24px;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px">
    <div style="width:60px;height:60px;background:#FFF3E6;border-radius:20px;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 14px">📍</div>
    <h3 style="font-size:16px;font-weight:800;color:#1A1108;margin-bottom:6px">PawCare membutuhkan akses lokasi</h3>
    <p style="font-size:12px;color:#9B8B7E;line-height:1.6;margin-bottom:16px">untuk menampilkan layanan terdekat, menghitung estimasi perjalanan, dan membantu proses penjemputan hewan.</p>
    <button onclick="requestLocation()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:13px;font-size:14px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer;margin-bottom:10px">Izinkan Lokasi</button>
    <button onclick="showManualInput()" style="width:100%;background:transparent;border:1.5px solid #EDE4DA;border-radius:14px;padding:12px;font-size:13px;font-weight:600;font-family:'Poppins',sans-serif;cursor:pointer;color:#6B5B4E">Masukkan Alamat Manual</button>
  </div>

  <!-- Main form (shown after location or manual) -->
  <div id="taxiForm" style="display:block">
    <div style="font-size:16px;font-weight:800;color:#1A1108;margin-bottom:14px">Where do you want to go?</div>

    <!-- Pickup -->
    <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:12px">
      <div style="position:relative;margin-bottom:10px">
        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:10px;height:10px;background:#E8742A;border-radius:50%;display:block"></span>
        <input id="pickupT" type="text" placeholder="Pickup Location"
          style="width:100%;padding:11px 12px 11px 30px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
      </div>
      <div style="position:relative">
        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px">🏁</span>
        <input id="destT" type="text" placeholder="Destination"
          style="width:100%;padding:11px 12px 11px 32px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
      </div>
    </div>

    <!-- Popular suggestions -->
    <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px">
      <?php foreach (($TAXI_LOCATIONS ?? []) as $loc): ?>
      <button class="loc-suggest" onclick="fillLocation(this)"
        data-name="<?= htmlspecialchars($loc['name']) ?>"
        style="display:flex;align-items:flex-start;gap:10px;padding:12px;background:#fff;border:1.5px solid #F5EAE0;border-radius:12px;cursor:pointer;text-align:left;transition:.2s">
        <span style="color:#E8742A;font-size:16px;flex-shrink:0">🔄</span>
        <div>
          <div style="font-size:13px;font-weight:600;color:#1A1108"><?= htmlspecialchars($loc['name']) ?></div>
          <div style="font-size:10px;color:#9B8B7E"><?= htmlspecialchars(mb_substr($loc['address'],0,60)) ?>...</div>
        </div>
      </button>
      <?php endforeach; ?>
    </div>

    <!-- Pet name -->
    <div style="background:#fff;border-radius:16px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
      <label style="font-size:11px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:6px">Pet Name</label>
      <input id="petT" type="text" placeholder="Nama anjing kamu..."
        style="width:100%;padding:11px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
    </div>

    <!-- Service selection -->
    <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:10px">Select Service</div>
    <div style="display:flex;gap:10px;margin-bottom:16px">
      <?php foreach ($services as $svc): ?>
      <button class="svc-btn" data-id="<?= $svc['id'] ?>"
        style="flex:1;padding:14px 8px;border-radius:16px;border:1.5px solid #EDE4DA;background:#fff;cursor:pointer;text-align:center;transition:.2s"
        onclick="selSvc(this)">
        <div style="font-size:20px;margin-bottom:4px"><?= $svc['icon'] ?></div>
        <div style="font-size:13px;font-weight:700;color:#1A1108"><?= htmlspecialchars($svc['name']) ?></div>
        <div style="font-size:12px;font-weight:800;color:#E8742A;margin:2px 0"><?= formatRupiah((int)$svc['price']) ?>/trip</div>
        <div style="font-size:10px;color:#9B8B7E"><?= htmlspecialchars($svc['description']) ?></div>
      </button>
      <?php endforeach; ?>
    </div>

    <button onclick="goTaxiPayment()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">→ Order Now</button>
  </div>
</div>

<script>
var selSvcId=null;
function selSvc(btn){
  selSvcId=btn.dataset.id;
  document.querySelectorAll('.svc-btn').forEach(function(b){b.style.background='#fff';b.style.borderColor='#EDE4DA';});
  btn.style.background='#FFF3E6';btn.style.borderColor='#E8742A';
}
function fillLocation(btn){
  var inp=document.getElementById('destT');
  inp.value=btn.dataset.name;
  document.querySelectorAll('.loc-suggest').forEach(function(b){b.style.background='#fff';});
  btn.style.background='#FFF8F4';
}
function requestLocation(){
  if(!navigator.geolocation){alert('Browser tidak mendukung geolocation.');return;}
  navigator.geolocation.getCurrentPosition(function(pos){
    document.getElementById('pickupT').value='Lokasi saya saat ini (lat:'+pos.coords.latitude.toFixed(4)+')';
  },function(){document.getElementById('pickupT').value='Lokasi tidak tersedia';});
}
function showManualInput(){
  document.getElementById('pickupT').focus();
}
function goTaxiPayment(){
  var pu=document.getElementById('pickupT').value.trim();
  var dst=document.getElementById('destT').value.trim();
  var pet=document.getElementById('petT').value.trim();
  if(!pu){alert('Masukkan lokasi pickup.');return;}
  if(!dst){alert('Masukkan destinasi.');return;}
  if(!pet){alert('Masukkan nama anjing kamu.');return;}
  if(!selSvcId){alert('Pilih jenis layanan taxi.');return;}
  window.location.href='<?= APP_URL ?>/services/taxi.php?step=3&svc='+selSvcId+'&pickup='+encodeURIComponent(pu)+'&dest='+encodeURIComponent(dst)+'&pet='+encodeURIComponent(pet);
}
// auto select first service
document.addEventListener('DOMContentLoaded',function(){
  var btn=document.querySelector('.svc-btn');if(btn)selSvc(btn);
});
</script>
<?php endif; ?>

<?php $activePage='bookings'; require_once __DIR__.'/../components/navbar.php'; ?>
</div>
<style>
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes pulseDot{0%,100%{box-shadow:0 0 0 0 rgba(232,116,42,.4)}50%{box-shadow:0 0 0 12px rgba(232,116,42,0)}}
</style>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
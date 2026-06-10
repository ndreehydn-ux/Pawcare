<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user  = getCurrentCustomer();
$step  = getInt('step', 1);
$trackingId = getParam('tracking');
global $PAYMENT_METHODS;

if (isPost() && postParam('action') === 'create_hotel') {
    requireCsrf();
    $hotelId  = postInt('hotel_id');
    $roomType = postParam('room_type');
    $checkin  = sanitizeDate(postParam('checkin'))  ?: date('Y-m-d');
    $checkout = sanitizeDate(postParam('checkout')) ?: date('Y-m-d', strtotime('+1 day'));
    $petName  = sanitizeString(postParam('pet_name'));
    // find hotel from DB
    $hotel = getHotelById($hotelId);
    $rooms = $hotel ? getHotelRooms($hotelId) : [];
    $room  = null;
    foreach ($rooms as $r) { if ($r['room_type'] === $roomType) { $room = $r; break; } }
    if (!$room && !empty($rooms)) $room = $rooms[0]; // fallback to first room

    if ($hotel && $petName && $checkin && $checkout) {
        $nights = max(1, (int)((strtotime($checkout)-strtotime($checkin))/86400));
        $base   = (int)(($room['price']??150000)*$nights);
        $fee    = (int)round($base*SERVICE_TAX_RATE);
        $tax    = (int)round(($base+$fee)*TAX_RATE);
        $total  = $base+$fee+$tax;
        $bid = createBooking([
            'user_id'      => $user['id'],
            'service_type' => 'hotel',
            'pet_name'     => $petName,
            'hotel_id'     => $hotelId,
            'check_in'     => $checkin,
            'check_out'    => $checkout,
            'nights'       => $nights,
            'status'       => 'confirmed',
            'base_price'   => $base,
            'service_fee'  => $fee,
            'tax_amount'   => $tax,
            'total_amount' => $total,
        ]);
        setFlash('success','Hotel booking berhasil! ID: '.$bid);
        header('Location:'.APP_URL.'/services/hotel.php?step=4&booking='.urlencode($bid));
        exit;
    }
    setFlash('error','Data tidak lengkap.');
}

$bookingData = null;
if (getParam('booking')) {
    $bookingData = getBookingSession('hotel_confirm');
    if (!$bookingData) {
        // fallback dummy
        $bookingData = ['check_in'=>date('Y-m-d'),'check_out'=>date('Y-m-d',strtotime('+1 day')),
            'nights'=>1,'pet_name'=>'Coco','service_fee'=>11250,'total_amount'=>236250,'order_id'=>getParam('booking')];
    }
}

$city     = getParam('city', 'jakarta');
// Dummy hotel data keyed by city
$_allHotels = [
  'jakarta'   => [
    ['id'=>1,'name'=>'The Paws Mansion','distance'=>'1.2 km from city center','price_from'=>225000,'rating'=>5.0,'photo'=>'','tags'=>['VET ON CALL','SPA'],'rooms'=>[
      ['room_type'=>'standard','price'=>225000,'amenities'=>'All-inclusive meals & playtime'],
      ['room_type'=>'deluxe','price'=>300000,'amenities'=>'All-inclusive meals, playtime & spa'],
      ['room_type'=>'suite','price'=>400000,'amenities'=>'Royal treatment, private yard & spa'],
    ]],
    ['id'=>2,'name'=>'Luxe Bark Suites','distance'=>'0.8 km from city center','price_from'=>180000,'rating'=>4.8,'photo'=>'','tags'=>['POOL','GARDEN'],'rooms'=>[
      ['room_type'=>'standard','price'=>180000,'amenities'=>'Meals & group playtime'],
      ['room_type'=>'suite','price'=>280000,'amenities'=>'Meals, private play & pool'],
    ]],
    ['id'=>3,'name'=>'Urban Pet Retreat','distance'=>'2.5 km from city center','price_from'=>150000,'rating'=>4.7,'photo'=>'','tags'=>['TRAINING'],'rooms'=>[
      ['room_type'=>'standard','price'=>150000,'amenities'=>'Basic care & meals'],
    ]],
  ],
  'tangerang' => [
    ['id'=>4,'name'=>'The Velvet Habitat','distance'=>'1.2 km from city center','price_from'=>220000,'rating'=>4.9,'photo'=>'','tags'=>['VET ON CALL','SPA'],'rooms'=>[
      ['room_type'=>'standard','price'=>220000,'amenities'=>'Meals & grooming'],
    ]],
    ['id'=>5,'name'=>'Cloud Nine Pet Hotel','distance'=>'0.6 km from city center','price_from'=>150000,'rating'=>4.8,'photo'=>'','tags'=>['POOL','GARDEN'],'rooms'=>[
      ['room_type'=>'standard','price'=>150000,'amenities'=>'Meals & play'],
    ]],
    ['id'=>6,'name'=>'The Sanctuary Estate','distance'=>'2.5 km from city center','price_from'=>120000,'rating'=>4.7,'photo'=>'','tags'=>['TRAINING'],'rooms'=>[
      ['room_type'=>'standard','price'=>120000,'amenities'=>'Basic care'],
    ]],
  ],
  'bogor'     => [
    ['id'=>7,'name'=>'Luxa Pet Manor','distance'=>'1.2 km from city center','price_from'=>200000,'rating'=>4.9,'photo'=>'','tags'=>['VET ON CALL','SPA'],'rooms'=>[
      ['room_type'=>'standard','price'=>200000,'amenities'=>'Full board'],
    ]],
    ['id'=>8,'name'=>'Pet Paradise Resort','distance'=>'0.8 km from city center','price_from'=>150000,'rating'=>4.8,'photo'=>'','tags'=>['POOL','GARDEN'],'rooms'=>[
      ['room_type'=>'standard','price'=>150000,'amenities'=>'Meals & pool'],
    ]],
  ],
];
$hotels = $_allHotels[$city] ?? $_allHotels['jakarta'];
$hotelId2 = getInt('hotel');
$hotelSel = null; $roomsSel = [];
if ($hotelId2) {
    foreach ($_allHotels as $_cityHotels) {
        foreach ($_cityHotels as $_h) {
            if ((int)$_h['id'] === $hotelId2) { $hotelSel = $_h; $roomsSel = $_h['rooms']; break 2; }
        }
    }
}

$cityOpts = ['jakarta'=>'Jakarta','tangerang'=>'Tangerang','bogor'=>'Bogor'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
  <title>Pet Hotel — PawCare</title>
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
  <a href="<?= $step>1&&!$trackingId ? APP_URL.'/services/hotel.php?step='.($step-1) : APP_URL.'/customer/home.php' ?>" class="back-btn">←</a>
  <h2 style="color:#E8742A">Pet Hotel</h2>
  <div style="width:36px"></div>
</header>

<?php if ($trackingId): ?>
<!-- ── LIVE TRACKING ─────────────────────────────────────── -->
<div style="padding:20px">
  <div style="background:#fff;border-radius:20px;padding:16px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:16px">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
      <div style="width:44px;height:44px;border-radius:50%;background:#FFF3E6;display:flex;align-items:center;justify-content:center;font-size:20px">🐶</div>
      <div style="flex:1"><div style="font-size:13px;font-weight:700">Pet Hotel · Coco</div><div style="font-size:10px;color:#9B8B7E">Room 201</div></div>
      <span style="background:#CCE5FF;color:#004085;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px">Checked In</span>
    </div>
    <?php foreach ([['Check In','10:33 AM',true],['Feeding Time','12:33 PM',true,true],['Playtime','02:30 PM'],['Nap Time','03:00 PM'],['Dinner','06:00 PM'],['Good Night','08:00 PM'],['Check-out','10 May, 10:30 AM']] as $row):
    $l = $row[0]; $t = $row[1]; $d = isset($row[2]) ? $row[2] : false; $a = isset($row[3]) ? $row[3] : false; ?>
    <div style="display:flex;gap:12px;padding:6px 0">
      <div style="width:16px;height:16px;border-radius:50%;background:<?= $d?'#22c55e':($a?'#E8742A':'#E0D8D0') ?>;flex-shrink:0;display:flex;align-items:center;justify-content:center;margin-top:2px">
        <?php if($d): ?><span style="color:#fff;font-size:8px;font-weight:700">✓</span><?php endif; ?>
      </div>
      <div><div style="font-size:12px;font-weight:<?= $d||$a?'700':'500' ?>;color:<?= $d||$a?'#1A1108':'#C4B4A8' ?>"><?= $l ?></div><div style="font-size:10px;color:#9B8B7E"><?= $t ?></div></div>
    </div>
    <?php endforeach; ?>
  </div>
  <!-- Camera feed placeholder -->
  <div style="background:#000;border-radius:16px;height:180px;display:flex;align-items:center;justify-content:center;margin-bottom:12px;position:relative">
    <span style="position:absolute;top:10px;right:10px;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px">● LIVE</span>
    <div style="text-align:center;color:#fff"><div style="font-size:40px;margin-bottom:8px">📷</div><div style="font-size:12px">Live Camera Feed</div></div>
  </div>
  <div style="font-size:13px;font-weight:700;color:#1A1108;margin-bottom:8px">Kondisi Pet</div>
  <div style="background:#D4EDDA;border-radius:12px;padding:12px;font-size:12px;color:#155724;font-weight:600">🟢 Sehat &amp; bahagia — Coco sedang menikmati waktu bermain</div>
</div>

<?php elseif ($step===4 && $bookingData): ?>
<!-- ── SUCCESS ──────────────────────────────────────────── -->
<div style="padding:24px;text-align:center">
  <div style="font-size:64px;margin-bottom:16px">✅</div>
  <h2 style="font-size:22px;font-weight:900;color:#1A1108;margin-bottom:6px">Booking Confirmed!</h2>
  <p style="font-size:13px;color:#9B8B7E;margin-bottom:24px">Your pet's luxury stay is successfully scheduled.</p>
  <div style="background:#fff;border-radius:20px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.06);text-align:left;margin-bottom:20px">
    <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=400&q=80" style="width:100%;height:120px;object-fit:cover;border-radius:14px;margin-bottom:14px" alt="Hotel">
    <div style="font-size:14px;font-weight:800;color:#1A1108;margin-bottom:10px">The Paws Mansion</div>
    <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px">
      <div style="font-size:12px;color:#9B8B7E">📅 <?= date('D, d M Y',strtotime($bookingData['check_in'])) ?> → <?= date('D, d M Y',strtotime($bookingData['check_out'])) ?> (<?= $bookingData['nights'] ?> malam)</div>
      <div style="font-size:12px;color:#9B8B7E">🐶 <?= htmlspecialchars($bookingData['pet_name']) ?></div>
    </div>
    <div style="border-top:1px solid #F5EAE0;padding-top:12px">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px"><span style="color:#9B8B7E">Service Fee</span><span><?= formatRupiah($bookingData['service_fee']) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:800;color:#E8742A;margin-top:6px"><span>Total Payment</span><span><?= formatRupiah($bookingData['total_amount']) ?></span></div>
    </div>
  </div>
  <a href="<?= APP_URL ?>/customer/home.php" style="display:block;background:#E8742A;color:#fff;padding:15px;border-radius:14px;font-size:15px;font-weight:700;text-decoration:none">Back to Home</a>
</div>

<?php elseif ($step===3 && $hotelSel): ?>
<!-- ── STEP 3: STAY SUMMARY + PAYMENT ────────────────────── -->
<?php
$checkin  = getParam('checkin', date('Y-m-d'));
$checkout = getParam('checkout', date('Y-m-d', strtotime('+1 day')));
$rtype    = getParam('room','standard');
$pet      = getParam('pet');
$nights   = max(1,(int)((strtotime($checkout)-strtotime($checkin))/86400));
$room     = null;
foreach ($roomsSel as $r){if($r['room_type']===$rtype){$room=$r;break;}}
if(!$room && !empty($roomsSel)) $room=$roomsSel[0];
$base   = (int)(($room['price']??150000)*$nights);
$fee    = (int)round($base*SERVICE_TAX_RATE);
$tax    = (int)round(($base+$fee)*TAX_RATE);
$total  = $base+$fee+$tax;
?>
<div style="padding:20px;padding-bottom:100px">
  <img src="<?= APP_URL ?>/<?= htmlspecialchars($hotelSel['photo']??'') ?>"
       style="width:100%;height:140px;object-fit:cover;border-radius:16px;margin-bottom:16px"
       onerror="this.src='https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=400&q=80'" alt="Hotel">

  <div style="font-size:11px;font-weight:700;color:#9B8B7E;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">Stay Summary</div>
  <div style="font-size:18px;font-weight:800;color:#1A1108;margin-bottom:12px"><?= htmlspecialchars($hotelSel['name']) ?></div>

  <div style="background:#FFF8F4;border-radius:16px;padding:14px;margin-bottom:14px;border:1.5px solid #F5EAE0">
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px"><span style="color:#9B8B7E">📅 Date &amp; Period</span><span style="font-weight:600"><?= date('d M',strtotime($checkin)) ?> – <?= date('d M', strtotime($checkout)) ?> (<?= $nights ?> Night<?= $nights>1?'s':'' ?>)</span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px"><span style="color:#9B8B7E">🏠 Room Type</span><span style="font-weight:600"><?= ucfirst($rtype) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px"><span style="color:#9B8B7E">🐶 Pet</span><span style="font-weight:600"><?= htmlspecialchars($pet) ?></span></div>
    <div style="border-top:1px solid #EDE4DA;margin-top:8px;padding-top:8px">
      <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E;margin-bottom:3px"><span>Room Rate (<?= $nights ?> night<?= $nights>1?'s':'' ?>)</span><span><?= formatRupiah($base) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E;margin-bottom:3px"><span>Service Fee</span><span><?= formatRupiah($fee) ?></span></div>
      <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:800;color:#E8742A;margin-top:6px"><span>Total Payment</span><span><?= formatRupiah($total) ?></span></div>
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
    <input type="hidden" name="action"    value="create_hotel">
    <input type="hidden" name="hotel_id"  value="<?= $hotelSel['id'] ?>">
    <input type="hidden" name="room_type" value="<?= htmlspecialchars($rtype) ?>">
    <input type="hidden" name="checkin"   value="<?= htmlspecialchars($checkin) ?>">
    <input type="hidden" name="checkout"  value="<?= htmlspecialchars($checkout) ?>">
    <input type="hidden" name="pet_name"  value="<?= htmlspecialchars($pet) ?>">
    <button type="submit" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">Confirm &amp; Pay Now</button>
    <p style="font-size:10px;color:#9B8B7E;text-align:center;margin-top:8px">By clicking "Confirm & Pay Now" you agree to our Terms of Service and Refund Policy.</p>
  </form>
</div>

<?php elseif ($step===2 && $hotelSel): ?>
<!-- ── STEP 2: HOTEL DETAIL + BOOK ───────────────────────── -->
<?php
$checkin  = getParam('checkin', date('Y-m-d'));
$checkout = getParam('checkout', date('Y-m-d', strtotime('+1 day')));
$nights   = max(1,(int)((strtotime($checkout)-strtotime($checkin))/86400));
$tags     = is_array($hotelSel['tags']) ? $hotelSel['tags'] : json_decode($hotelSel['tags']??'[]',true);
?>
<div style="padding:0 0 100px">
  <div style="font-size:11px;color:#9B8B7E;padding:12px 20px 0"><?= ucfirst($city) ?> · <?= date('M d',strtotime($checkin)) ?> · 1 Pet</div>
  <div style="padding:0 20px;margin-top:4px">
    <div style="position:relative;border-radius:16px;overflow:hidden;height:200px;margin-bottom:16px">
      <img src="<?= APP_URL ?>/<?= htmlspecialchars($hotelSel['photo']??'') ?>"
           style="width:100%;height:100%;object-fit:cover"
           onerror="this.src='https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=400&q=80'" alt="">
      <div style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,.5);color:#F5A623;font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px">★ <?= number_format((float)$hotelSel['rating'],1) ?></div>
    </div>
    <div style="font-size:18px;font-weight:800;color:#1A1108;margin-bottom:4px"><?= htmlspecialchars($hotelSel['name']) ?></div>
    <div style="font-size:12px;color:#9B8B7E;margin-bottom:12px">📍 <?= htmlspecialchars($hotelSel['distance']) ?></div>
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px">
      <?php foreach ($tags as $tag): ?>
        <span style="background:#FFF3E6;color:#E8742A;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px"><?= htmlspecialchars($tag) ?></span>
      <?php endforeach; ?>
    </div>

    <!-- Room types -->
    <?php if (!empty($roomsSel)): ?>
    <div style="font-size:13px;font-weight:700;color:#1A1108;margin-bottom:10px">Select Room</div>
    <?php foreach ($roomsSel as $room): ?>
    <label style="display:flex;align-items:center;gap:12px;padding:12px;background:#fff;border-radius:14px;border:1.5px solid #EDE4DA;margin-bottom:8px;cursor:pointer;transition:.2s">
      <input type="radio" name="roomtype" value="<?= $room['room_type'] ?>" style="accent-color:#E8742A">
      <div style="flex:1">
        <div style="font-size:13px;font-weight:700;color:#1A1108;text-transform:capitalize"><?= $room['room_type'] ?></div>
        <div style="font-size:11px;color:#9B8B7E"><?= htmlspecialchars($room['amenities']) ?></div>
      </div>
      <div style="font-size:13px;font-weight:800;color:#E8742A"><?= formatRupiah((int)$room['price']) ?>/night</div>
    </label>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Pet name -->
    <div style="margin:14px 0">
      <label style="font-size:12px;font-weight:700;color:#9B8B7E;display:block;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px">Pet Name</label>
      <input id="petH" type="text" placeholder="Nama anjing kamu..." value="Coco"
        style="width:100%;padding:12px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box">
    </div>

    <button onclick="goHotelSummary()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:15px;font-size:15px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer">→ Order Now</button>
  </div>
</div>
<script>
function goHotelSummary(){
  var roomSel=document.querySelector('input[name="roomtype"]:checked');
  var pet=document.getElementById('petH').value.trim();
  if(!roomSel){alert('Pilih tipe kamar.');return;}
  if(!pet){alert('Masukkan nama hewan peliharaan.');return;}
  window.location.href='<?= APP_URL ?>/services/hotel.php?step=3&hotel=<?= $hotelSel['id'] ?>&city=<?= $city ?>&checkin=<?= urlencode($checkin) ?>&checkout=<?= urlencode($checkout) ?>&room='+roomSel.value+'&pet='+encodeURIComponent(pet);
}
</script>

<?php else: ?>
<!-- ── STEP 1: SELECT CITY + DATE + HOTEL LIST ───────────── -->
<div style="padding:20px;padding-bottom:100px">
  <!-- City tabs -->
  <div style="font-size:16px;font-weight:800;color:#1A1108;margin-bottom:12px">Select City</div>
  <div style="display:flex;gap:8px;margin-bottom:20px">
    <?php foreach ($cityOpts as $ck => $cl): ?>
    <a href="<?= APP_URL ?>/services/hotel.php?city=<?= $ck ?>"
       style="padding:8px 20px;border-radius:20px;font-size:13px;font-weight:600;text-decoration:none;transition:.2s;<?= $city===$ck ? 'background:#E8742A;color:#fff' : 'background:#F5EAE0;color:#6B5B4E' ?>">
      <?= $cl ?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Date picker -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:20px">
    <div id="calLabel2" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
      <button onclick="prevM()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#9B8B7E">‹</button>
      <span id="calMonthLbl2" style="font-size:14px;font-weight:700"></span>
      <button onclick="nextM()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#9B8B7E">›</button>
    </div>
    <div id="calG2" style="display:grid;grid-template-columns:repeat(7,1fr);gap:3px;text-align:center;font-size:11px"></div>
    <input type="hidden" id="ciInput" value="<?= date('Y-m-d') ?>">
    <input type="hidden" id="coInput" value="<?= date('Y-m-d',strtotime('+1 day')) ?>">
    <div style="display:flex;gap:10px;margin-top:12px">
      <div style="flex:1;background:#FFF3E6;border-radius:10px;padding:8px;text-align:center"><div style="font-size:9px;color:#9B8B7E;font-weight:600;text-transform:uppercase">Check In</div><div id="ciDisplay" style="font-size:12px;font-weight:700;color:#E8742A"><?= date('d M Y') ?></div></div>
      <div style="flex:1;background:#FFF3E6;border-radius:10px;padding:8px;text-align:center"><div style="font-size:9px;color:#9B8B7E;font-weight:600;text-transform:uppercase">Check Out</div><div id="coDisplay" style="font-size:12px;font-weight:700;color:#E8742A"><?= date('d M Y',strtotime('+1 day')) ?></div></div>
    </div>
  </div>

  <button onclick="searchHotels()" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:13px;font-size:14px;font-weight:700;font-family:'Poppins',sans-serif;cursor:pointer;margin-bottom:20px">Search Available Hotels</button>

  <!-- Hotel list -->
  <div style="font-size:16px;font-weight:800;color:#1A1108;margin-bottom:12px">Recommended for You</div>
  <div style="display:flex;flex-direction:column;gap:14px">
  <?php foreach ($hotels as $h):
    $htags = is_array($h['tags']) ? $h['tags'] : json_decode($h['tags']??'[]',true);
  ?>
    <div style="background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.06)">
      <div style="position:relative;height:160px">
        <img src="<?= APP_URL ?>/<?= htmlspecialchars($h['photo']??'') ?>"
             style="width:100%;height:100%;object-fit:cover"
             onerror="this.src='https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=400&q=80'" alt="">
        <div style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,.5);color:#F5A623;font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px">★ <?= number_format((float)$h['rating'],1) ?></div>
      </div>
      <div style="padding:14px">
        <div style="font-size:15px;font-weight:800;color:#1A1108;margin-bottom:2px"><?= htmlspecialchars($h['name']) ?></div>
        <div style="font-size:11px;color:#9B8B7E;margin-bottom:8px">📍 <?= htmlspecialchars($h['distance']) ?></div>
        <div style="display:flex;align-items:center;justify-content:space-between">
          <div style="display:flex;gap:5px;flex-wrap:wrap">
            <?php foreach ($htags as $tg): ?>
              <span style="background:#FFF3E6;color:#E8742A;font-size:9px;font-weight:700;padding:2px 8px;border-radius:20px"><?= htmlspecialchars($tg) ?></span>
            <?php endforeach; ?>
          </div>
          <div style="text-align:right">
            <div style="font-size:9px;color:#9B8B7E">Starts from</div>
            <div style="font-size:13px;font-weight:800;color:#E8742A"><?= formatRupiah((int)$h['price_from']) ?>/night</div>
          </div>
        </div>
        <a href="<?= APP_URL ?>/services/hotel.php?step=2&hotel=<?= $h['id'] ?>&city=<?= $city ?>"
           style="display:block;background:#E8742A;color:#fff;padding:10px;border-radius:12px;font-size:13px;font-weight:700;text-align:center;text-decoration:none;margin-top:12px">
          Select Hotel
        </a>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
</div>
<script>
var cy=<?= (int)date('Y') ?>,cm=<?= (int)date('n')-1 ?>,selCI=document.getElementById('ciInput').value,selCO=document.getElementById('coInput').value,selMode='ci';
var months=['January','February','March','April','May','June','July','August','September','October','November','December'];
renderH();
function renderH(){
  document.getElementById('calMonthLbl2').textContent=months[cm]+' '+cy;
  var g=document.getElementById('calG2');g.innerHTML='';
  ['S','M','T','W','T','F','S'].forEach(function(d){var e=document.createElement('div');e.textContent=d;e.style.cssText='font-weight:700;color:#C4B4A8;padding:3px 0;font-size:9px';g.appendChild(e);});
  var f=new Date(cy,cm,1).getDay(),nd=new Date(cy,cm+1,0).getDate(),today=new Date();today.setHours(0,0,0,0);
  for(var i=0;i<f;i++){g.appendChild(document.createElement('div'));}
  for(var d=1;d<=nd;d++){
    (function(day){
      var dt=new Date(cy,cm,day),ds=cy+'-'+(String(cm+1).padStart(2,'0'))+'-'+(String(day).padStart(2,'0'));
      var el=document.createElement('div');el.textContent=day;
      var past=dt<today;
      el.style.cssText='padding:5px 2px;border-radius:8px;cursor:'+(past?'default':'pointer')+';font-size:11px;font-weight:600;color:'+(past?'#D0C8C0':'#1A1108');
      if(ds===selCI||ds===selCO){el.style.background='#E8742A';el.style.color='#fff';}
      if(!past)el.onclick=function(){
        if(selMode==='ci'||ds<=selCI){selCI=ds;selCO='';selMode='co';}else{selCO=ds;selMode='ci';}
        document.getElementById('ciInput').value=selCI;
        document.getElementById('coInput').value=selCO;
        document.getElementById('ciDisplay').textContent=fmtDate(selCI);
        document.getElementById('coDisplay').textContent=selCO?fmtDate(selCO):'—';
        renderH();
      };
      g.appendChild(el);
    })(d);
  }
}
function fmtDate(s){if(!s)return'—';var d=new Date(s);return d.toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});}
function prevM(){cm--;if(cm<0){cm=11;cy--;}renderH();}
function nextM(){cm++;if(cm>11){cm=0;cy++;}renderH();}
function searchHotels(){
  if(!selCI||!selCO||selCO<=selCI){alert('Pilih tanggal check-in dan check-out yang valid.');return;}
  window.location.href='<?= APP_URL ?>/services/hotel.php?city=<?= $city ?>&checkin='+selCI+'&checkout='+selCO;
}
</script>
<?php endif; ?>

<?php $activePage='bookings'; require_once __DIR__.'/../components/navbar.php'; ?>
</div>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
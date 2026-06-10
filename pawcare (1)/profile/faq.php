<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$faqs   = getAllFaq();
$search = getParam('q', '');
if ($search) {
    $faqs = array_values(array_filter($faqs, fn($f) => stripos($f['question'],$search)!==false || stripos($f['answer'],$search)!==false));
}

$categories = [];
foreach ($faqs as $f) {
    $cat = $f['category'] ?? 'general';
    if (!isset($categories[$cat])) $categories[$cat] = [];
    $categories[$cat][] = $f;
}

$catLabels = ['general'=>'Umum','grooming'=>'Grooming','walking'=>'Pet Walking','hotel'=>'Pet Hotel','taxi'=>'Pet Taxi','payment'=>'Pembayaran','booking'=>'Booking','shop'=>'Pet Shop','privacy'=>'Privasi'];
$activePage = 'profile';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>FAQ — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/profile.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-wrapper">

<header class="page-header">
  <a href="<?= APP_URL ?>/customer/profile.php" class="back-btn">←</a>
  <h2>Bantuan &amp; FAQ</h2>
  <div style="width:36px"></div>
</header>

<!-- Hero -->
<div style="background:#fff;padding:20px;text-align:center;border-bottom:8px solid #F9F5F0">
  <div style="font-size:48px;margin-bottom:8px">❓</div>
  <h3 style="font-size:16px;font-weight:800;color:#1A1108;margin-bottom:4px">Bantuan &amp; FAQ</h3>
  <p style="font-size:12px;color:#9B8B7E;line-height:1.6">Temukan jawaban atas pertanyaan yang sering diajukan seputar layanan PawCare.</p>
</div>

<!-- Search -->
<div style="padding:16px;background:#fff;border-bottom:1px solid #F5EAE0">
  <form method="GET" action="">
    <div style="position:relative">
      <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px">🔍</span>
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
             placeholder="Cari pertanyaan..."
             style="width:100%;padding:12px 14px 12px 42px;border:1.5px solid #EDE4DA;border-radius:14px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;box-sizing:border-box;background:#F9F5F0"
             onfocus="this.style.borderColor='#E8742A';this.style.background='#fff'"
             onblur="this.style.borderColor='#EDE4DA';this.style.background='#F9F5F0'">
    </div>
  </form>
</div>

<!-- FAQ List -->
<div style="padding:16px;display:flex;flex-direction:column;gap:8px;padding-bottom:90px">

<?php if (empty($faqs)): ?>
  <div style="padding:40px;text-align:center;color:#9B8B7E">
    <div style="font-size:40px;margin-bottom:12px">🔍</div>
    <p style="font-size:14px;font-weight:600">Tidak ada pertanyaan yang cocok dengan pencarian "<strong><?= htmlspecialchars($search) ?></strong>"</p>
    <a href="?" style="color:#E8742A;font-weight:700;font-size:13px">Lihat semua FAQ</a>
  </div>
<?php else: ?>
  <?php foreach ($faqs as $i => $f): ?>
  <div class="faq-item animate-fade-in-up" style="animation-delay:<?= $i*0.04 ?>s;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05);border:1.5px solid #F5EAE0">
    <button onclick="toggleFaq(this)" style="width:100%;background:none;border:none;padding:16px;display:flex;align-items:center;gap:12px;cursor:pointer;text-align:left;font-family:'Poppins',sans-serif">
      <div style="width:32px;height:32px;border-radius:10px;background:#FFF3E6;color:#E8742A;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;flex-shrink:0">Q</div>
      <span style="flex:1;font-size:13px;font-weight:600;color:#1A1108;line-height:1.4"><?= htmlspecialchars($f['question']) ?></span>
      <span class="faq-chev" style="font-size:18px;color:#9B8B7E;transition:transform .3s;flex-shrink:0">▾</span>
    </button>
    <div class="faq-ans" style="max-height:0;overflow:hidden;transition:max-height .35s ease">
      <div style="padding:0 16px 16px 60px;font-size:13px;color:#6B5B4E;line-height:1.7"><?= htmlspecialchars($f['answer']) ?></div>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>

  <!-- Contact CTA -->
  <div style="background:linear-gradient(135deg,#E8742A,#F5A623);border-radius:18px;padding:20px;display:flex;align-items:center;gap:14px;margin-top:8px">
    <div style="font-size:36px">💬</div>
    <div style="flex:1">
      <div style="font-size:14px;font-weight:800;color:#fff;margin-bottom:2px">Masih ada pertanyaan?</div>
      <div style="font-size:11px;color:rgba(255,255,255,.8)">Tim CS kami siap membantu 08.00–22.00</div>
    </div>
  </div>
  <a href="mailto:support@pawcare.id" style="display:block;background:#E8742A;color:#fff;padding:13px;border-radius:14px;font-size:14px;font-weight:700;text-align:center;text-decoration:none">Hubungi Customer Service</a>
</div>

<?php require_once __DIR__ . '/../components/navbar.php'; ?>

</div>
<script>
function toggleFaq(btn) {
  var item = btn.closest('.faq-item');
  var ans  = item.querySelector('.faq-ans');
  var chev = btn.querySelector('.faq-chev');
  var open = ans.style.maxHeight !== '0px' && ans.style.maxHeight !== '';
  // Close all
  document.querySelectorAll('.faq-ans').forEach(function(a){a.style.maxHeight='0';});
  document.querySelectorAll('.faq-chev').forEach(function(c){c.style.transform='rotate(0)';});
  if (!open) {
    ans.style.maxHeight = ans.scrollHeight + 'px';
    chev.style.transform = 'rotate(180deg)';
  }
}
</script>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
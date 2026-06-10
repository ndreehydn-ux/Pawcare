<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location: ' . APP_URL . '/auth/login.php'); exit; }

$orderId   = sanitizeString($_GET['order'] ?? '');
$bank      = sanitizeString($_GET['bank'] ?? 'bca');
$isService = (bool)($_GET['service'] ?? false);
if ($isService) {
    $order = $orderId ? dbRow("SELECT *, total_amount FROM bookings WHERE id=? AND user_id=?", [$orderId, (int)$user['id']]) : null;
} else {
    $order = $orderId ? dbRow("SELECT * FROM shop_orders WHERE id=? AND user_id=?", [$orderId, (int)$user['id']]) : null;
}
if (!$order) { header('Location: ' . APP_URL . '/customer/shop.php'); exit; }

$total = (int)($order['total_amount'] ?? $order['grand_total'] ?? 0);

$banks = [
    'bca' => [
        'name'   => 'BCA Virtual Account',
        'color'  => '#003087',
        'icon'   => '🏦',
        'logo'   => 'BCA',
        'va'     => '8006' . str_pad((string)$user['id'], 8, '0', STR_PAD_LEFT) . rand(100,999),
        'steps'  => [
            'Buka aplikasi m-Banking BCA / ATM BCA',
            'Pilih Transfer → BCA Virtual Account',
            'Masukkan nomor VA di bawah',
            'Konfirmasi & selesaikan pembayaran',
        ],
    ],
    'mandiri' => [
        'name'   => 'Mandiri Virtual Account',
        'color'  => '#003090',
        'icon'   => '🏦',
        'logo'   => 'Mandiri',
        'va'     => '70012' . str_pad((string)$user['id'], 8, '0', STR_PAD_LEFT) . rand(10,99),
        'steps'  => [
            'Buka aplikasi Livin\' by Mandiri / ATM Mandiri',
            'Pilih Pembayaran → Multipayment',
            'Masukkan kode perusahaan 70012 lalu nomor VA',
            'Konfirmasi & selesaikan pembayaran',
        ],
    ],
];

$bankInfo = $banks[$bank] ?? $banks['bca'];
$vaNumber = $bankInfo['va'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= $bankInfo['name'] ?> — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <style>
    body { background: #EDE4D8; font-family: var(--font, 'Poppins', sans-serif); }
    .va-page { min-height: calc(100vh - 64px); display: flex; flex-direction: column; padding-bottom: 80px; background: #F8F4F0; }

    .va-header { display: flex; align-items: center; gap: 12px; padding: 14px 20px; background: #fff; border-bottom: 1px solid var(--border); }
    .va-back { width: 36px; height: 36px; border-radius: 50%; background: var(--bg-input, #F3F4F6); border: none; font-size: 18px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--text-secondary, #374151); text-decoration: none; }
    .va-back:hover { background: var(--primary-pale, #FFF5EB); color: var(--primary, #E8762B); }
    .va-header h2 { flex: 1; text-align: center; font-size: 16px; font-weight: 700; color: var(--primary, #E8762B); }

    .va-body { padding: 20px; display: flex; flex-direction: column; gap: 16px; }

    /* Total */
    .va-total-card { background: #fff; border-radius: 20px; padding: 20px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,.07); }
    .va-total-label { font-size: 12px; color: var(--text-muted, #6B7280); margin-bottom: 4px; }
    .va-total-amount { font-size: 32px; font-weight: 900; color: var(--text-dark, #1A1A2E); }
    .va-total-order { font-size: 12px; color: var(--text-muted, #6B7280); margin-top: 4px; font-family: monospace; }

    /* VA Card */
    .va-card {
      background: #fff; border-radius: 20px; overflow: hidden;
      box-shadow: 0 4px 20px rgba(0,0,0,.07);
    }
    .va-card-header {
      padding: 18px 20px;
      background: linear-gradient(135deg, <?= $bankInfo['color'] ?>, <?= $bankInfo['color'] ?>CC);
      display: flex; align-items: center; justify-content: space-between;
    }
    .va-bank-logo-text { font-size: 24px; font-weight: 900; color: #fff; letter-spacing: -1px; }
    .va-bank-type { font-size: 12px; color: rgba(255,255,255,.8); }

    .va-card-body { padding: 20px; }
    .va-number-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: var(--text-muted, #6B7280); margin-bottom: 8px; }
    .va-number-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 4px; }
    .va-number { font-size: 22px; font-weight: 800; letter-spacing: 3px; color: var(--text-dark, #1A1A2E); font-family: monospace; }
    .va-copy-btn {
      display: flex; align-items: center; gap: 6px; padding: 8px 16px;
      background: var(--primary-pale, #FFF5EB); color: var(--primary, #E8762B);
      border: 1.5px solid var(--primary, #E8762B); border-radius: 50px;
      font-family: var(--font, 'Poppins', sans-serif); font-size: 12px; font-weight: 700;
      cursor: pointer; transition: all .3s ease; flex-shrink: 0;
    }
    .va-copy-btn:hover, .va-copy-btn.copied { background: var(--primary, #E8762B); color: #fff; }

    .va-amount-label { font-size: 11px; color: var(--text-muted, #6B7280); margin-top: 12px; margin-bottom: 4px; }
    .va-amount { font-size: 18px; font-weight: 800; color: var(--primary, #E8762B); }

    /* Countdown */
    .va-countdown {
      display: flex; align-items: center; gap: 10px;
      background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 12px;
      padding: 10px 14px; margin-top: 14px;
    }
    .countdown-icon { font-size: 20px; }
    .countdown-text { font-size: 12px; color: #92400E; }
    #vaCountdown { font-weight: 800; font-size: 14px; color: #D97706; }

    /* Steps card */
    .steps-card { background: #fff; border-radius: 20px; padding: 20px; box-shadow: 0 4px 20px rgba(0,0,0,.07); }
    .steps-card-title { font-size: 14px; font-weight: 700; color: var(--text-dark, #1A1A2E); margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
    .step-item { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
    .step-item:last-child { margin-bottom: 0; }
    .step-num { width: 28px; height: 28px; border-radius: 50%; background: var(--primary, #E8762B); color: #fff; font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .step-text { font-size: 13px; color: var(--text-secondary, #374151); line-height: 1.6; padding-top: 4px; }

    /* Important note */
    .va-note { background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 16px; padding: 14px 16px; }
    .va-note-title { font-size: 13px; font-weight: 700; color: #1D4ED8; margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
    .va-note-list { list-style: none; padding: 0; margin: 0; }
    .va-note-list li { font-size: 12px; color: #1E40AF; padding: 3px 0; display: flex; align-items: flex-start; gap: 6px; }
    .va-note-list li::before { content: '•'; color: #3B82F6; flex-shrink: 0; margin-top: 1px; }

    /* Confirm button */
    .va-confirm-btn {
      display: block; padding: 15px; background: var(--primary, #E8762B); color: #fff;
      font-family: var(--font, 'Poppins', sans-serif); font-size: 15px; font-weight: 800;
      border: none; border-radius: 16px; cursor: pointer; transition: all .3s ease;
      box-shadow: 0 4px 20px rgba(232,118,43,.35); text-decoration: none; text-align: center; width: 100%;
    }
    .va-confirm-btn:hover { background: #C55E1A; transform: translateY(-1px); box-shadow: 0 6px 28px rgba(232,118,43,.45); }

    /* Toast */
    .toast-container { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); z-index: 999; }
    .toast { background: #1A1A2E; color: #fff; padding: 12px 24px; border-radius: 50px; font-size: 13px; font-weight: 600; opacity: 0; transform: translateY(10px); transition: all .3s ease; white-space: nowrap; }
    .toast.show { opacity: 1; transform: translateY(0); }

    @keyframes fadeInUp { from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)} }
    .animate-fade-in-up { animation: fadeInUp .4s ease both; }
  </style>
</head>
<body>
<div class="app-wrapper">
<div class="va-page">

  <!-- Header -->
  <div class="va-header">
    <a class="va-back" href="<?= APP_URL ?>/shop/payment.php">←</a>
    <h2><?= htmlspecialchars($bankInfo['logo']) ?> Virtual Account</h2>
    <div style="width:36px"></div>
  </div>

  <div class="va-body">

    <!-- Total -->
    <div class="va-total-card animate-fade-in-up">
      <div class="va-total-label">Total Pembayaran</div>
      <div class="va-total-amount"><?= formatRupiah($total) ?></div>
      <div class="va-total-order">Order: <?= htmlspecialchars($orderId) ?></div>
    </div>

    <!-- VA Card -->
    <div class="va-card animate-fade-in-up">
      <div class="va-card-header">
        <div>
          <div class="va-bank-logo-text"><?= htmlspecialchars($bankInfo['logo']) ?></div>
          <div class="va-bank-type">Virtual Account</div>
        </div>
        <div style="font-size:40px">🏦</div>
      </div>
      <div class="va-card-body">
        <div class="va-number-label">Nomor Virtual Account</div>
        <div class="va-number-row">
          <div class="va-number" id="vaNumber"><?= htmlspecialchars($vaNumber) ?></div>
          <button class="va-copy-btn" id="copyBtn" onclick="copyVA()">
            📋 Salin
          </button>
        </div>
        <div class="va-amount-label">Jumlah yang harus ditransfer</div>
        <div class="va-amount"><?= formatRupiah($total) ?></div>

        <div class="va-countdown">
          <div class="countdown-icon">⏱️</div>
          <div class="countdown-text">
            Bayar sebelum <span id="vaCountdown">23:59</span> — pesanan otomatis dibatalkan jika melewati batas
          </div>
        </div>
      </div>
    </div>

    <!-- Steps -->
    <div class="steps-card animate-fade-in-up">
      <div class="steps-card-title">📋 Cara Pembayaran</div>
      <?php foreach ($bankInfo['steps'] as $i => $step): ?>
      <div class="step-item">
        <div class="step-num"><?= $i + 1 ?></div>
        <div class="step-text"><?= htmlspecialchars($step) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Notes -->
    <div class="va-note animate-fade-in-up">
      <div class="va-note-title">ℹ️ Informasi Penting</div>
      <ul class="va-note-list">
        <li>Transfer tepat sesuai nominal yang tertera, termasuk angka unik.</li>
        <li>Pembayaran akan dikonfirmasi otomatis dalam 5-10 menit setelah transfer.</li>
        <li>Simpan bukti transfer sebagai referensi jika ada kendala.</li>
        <li>Nomor VA hanya berlaku untuk 1 transaksi ini.</li>
      </ul>
    </div>

    <!-- Confirm -->
    <a href="<?= APP_URL ?>/shop/order-success.php?order=<?= urlencode($orderId) ?>" class="va-confirm-btn animate-fade-in-up">
      ✅ Saya Sudah Transfer
    </a>

  </div>
</div><!-- /va-page -->
<?php $activePage="shop"; require_once __DIR__.'/../components/navbar.php'; ?>
</div><!-- /app-wrapper -->



<script>
function showToast(msg) {
  const t = document.createElement('div');
  t.className = 'toast';
  t.textContent = msg;
  document.getElementById('toastContainer').appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 2500);
}

function copyVA() {
  const va  = document.getElementById('vaNumber').textContent.trim();
  const btn = document.getElementById('copyBtn');
  navigator.clipboard.writeText(va).then(() => {
    btn.textContent = '✓ Tersalin!';
    btn.classList.add('copied');
    showToast('✅ Nomor VA disalin: ' + va);
    setTimeout(() => { btn.textContent = '📋 Salin'; btn.classList.remove('copied'); }, 2000);
  }).catch(() => {
    // Fallback
    const el = document.createElement('textarea');
    el.value = va;
    document.body.appendChild(el);
    el.select();
    document.execCommand('copy');
    document.body.removeChild(el);
    showToast('✅ Nomor VA disalin!');
  });
}

// 24-hour countdown
let secs = 24 * 60 * 60 - 1;
const el = document.getElementById('vaCountdown');
const iv = setInterval(() => {
  if (secs <= 0) { clearInterval(iv); el.textContent = 'Kedaluwarsa'; return; }
  secs--;
  const h = Math.floor(secs / 3600).toString().padStart(2,'0');
  const m = Math.floor((secs % 3600) / 60).toString().padStart(2,'0');
  const s = (secs % 60).toString().padStart(2,'0');
  el.textContent = h + ':' + m + ':' + s;
}, 1000);
</script>
<script src="<?= APP_URL ?>/assets/js/animation.js"></script>
</body>
</html>
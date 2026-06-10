<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location: ' . APP_URL . '/auth/login.php'); exit; }

$orderId = sanitizeString($_GET['order'] ?? '');
$order   = $orderId ? dbRow("SELECT * FROM shop_orders WHERE id = ? AND user_id = ?", [$orderId, (int)$user['id']]) : null;
if (!$order) { header('Location: ' . APP_URL . '/customer/shop.php'); exit; }

$total = (int) $order['total_amount'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>QRIS — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/../assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/../assets/css/animation.css">
  <style>
    body { background:#F8F4F0;font-family:var(--font); }
    .qris-page { min-height:100vh;display:flex;flex-direction:column; }
    .qris-header { display:flex;align-items:center;gap:12px;padding:14px 20px;background:#fff;border-bottom:1px solid var(--border); }
    .qris-header h2 { flex:1;text-align:center;font-size:16px;font-weight:700;color:var(--primary); }
    .q-back { width:36px;height:36px;border-radius:50%;background:var(--bg-input);border:none;font-size:18px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-secondary);text-decoration:none; }

    .qris-body { flex:1;display:flex;flex-direction:column;align-items:center;padding:24px 20px; }

    .qris-total-label { font-size:12px;color:var(--text-muted);text-align:center;margin-bottom:4px; }
    .qris-total { font-size:36px;font-weight:900;color:var(--text-dark);text-align:center;margin-bottom:20px; }

    .qris-card {
      background:#fff;border-radius:24px;padding:24px;text-align:center;
      box-shadow:0 4px 24px rgba(0,0,0,.08);width:100%;max-width:320px;
      animation: scaleIn .4s ease both;
    }
    .qris-brand { font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted);margin-bottom:12px; }
    .qris-logo { font-size:28px;font-weight:900;color:var(--primary);margin-bottom:16px; }

    /* Fake QR code using CSS grid */
    .qr-wrap {
      width:200px;height:200px;margin:0 auto 16px;border-radius:12px;
      background:#fff;border:2px solid var(--border);overflow:hidden;
      display:flex;align-items:center;justify-content:center;position:relative;
    }
    .qr-grid { display:grid;grid-template-columns:repeat(21,1fr);gap:1px;width:180px;height:180px; }
    .qr-cell { border-radius:1px; }
    .qr-cell.b { background:#1A1A2E; }
    .qr-cell.w { background:#fff; }
    /* QR overlay paw icon */
    .qr-center {
      position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
      width:36px;height:36px;background:var(--primary);border-radius:8px;
      display:flex;align-items:center;justify-content:center;font-size:18px;
      box-shadow:0 2px 8px rgba(232,116,42,.4);
    }
    .qris-order-id { font-size:11px;color:var(--text-muted);margin-bottom:4px; }
    .qris-merchant { font-size:14px;font-weight:700;color:var(--text-dark);margin-bottom:16px; }

    .countdown-wrap {
      display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-muted);
      background:var(--bg-input);padding:8px 16px;border-radius:50px;margin-bottom:16px;
    }
    .countdown-dot { width:8px;height:8px;border-radius:50%;background:var(--warning);animation:pulse 1.5s infinite; }
    #countdown { font-weight:700;color:var(--warning); }

    .qris-dl-btn {
      display:flex;align-items:center;justify-content:center;gap:6px;
      padding:10px 24px;background:var(--bg-input);border:1.5px solid var(--border);
      border-radius:50px;font-family:var(--font);font-size:13px;font-weight:600;
      color:var(--text-secondary);cursor:pointer;transition:var(--transition);margin:0 auto;
    }
    .qris-dl-btn:hover { background:var(--primary-pale);color:var(--primary);border-color:var(--primary); }

    .qris-note {
      background:#fff;border-radius:16px;padding:16px;margin-top:16px;
      box-shadow:0 2px 8px rgba(0,0,0,.05);width:100%;max-width:320px;
      font-size:12px;color:var(--text-secondary);line-height:1.8;
    }
    .qris-note strong { color:var(--text-dark); }
    .qris-note-title { font-size:13px;font-weight:700;color:var(--text-dark);margin-bottom:8px;display:flex;align-items:center;gap:6px; }
    .qris-note-step { display:flex;align-items:flex-start;gap:8px;margin-bottom:6px; }
    .qris-note-num { width:18px;height:18px;border-radius:50%;background:var(--primary-pale);color:var(--primary);font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px; }

    .confirm-btn {
      display:block;margin:20px auto 0;padding:15px 48px;background:var(--primary);color:#fff;
      font-family:var(--font);font-size:15px;font-weight:800;border:none;border-radius:999px;
      cursor:pointer;transition:var(--transition);box-shadow:0 4px 20px rgba(232,116,42,.35);
      text-decoration:none;text-align:center;
    }
    .confirm-btn:hover { background:var(--primary-dark);transform:translateY(-1px); }

    @keyframes pulse { 0%,100%{opacity:1}50%{opacity:.4} }
    @keyframes scaleIn { from{opacity:0;transform:scale(.92)}to{opacity:1;transform:scale(1)} }
  </style>
</head>
<body>
<div class="qris-page">
  <div class="qris-header">
    <a class="q-back" href="<?= APP_URL ?>/shop/payment.php">←</a>
    <h2>Scan QRIS</h2>
    <div style="width:36px"></div>
  </div>

  <div class="qris-body">
    <div class="qris-total-label">Total Pembayaran</div>
    <div class="qris-total"><?= formatRupiah($total) ?></div>

    <div class="qris-card">
      <div class="qris-brand">Scan QRIS untuk membayar</div>
      <div class="qris-logo">🐾 PawCare</div>

      <!-- Fake QRIS image (pattern based) -->
      <div class="qr-wrap">
        <canvas id="qrCanvas" width="180" height="180" style="border-radius:8px;"></canvas>
        <div class="qr-center">🐾</div>
      </div>

      <div class="qris-order-id">Order #<?= htmlspecialchars($orderId) ?></div>
      <div class="qris-merchant">PawCare Official Store</div>

      <div class="countdown-wrap">
        <div class="countdown-dot"></div>
        <span>Berlaku <span id="countdown">14:59</span></span>
      </div>

      <button class="qris-dl-btn" onclick="downloadQR()">⬇ Download QR</button>
    </div>

    <div class="qris-note">
      <div class="qris-note-title">📱 Cara Bayar</div>
      <div class="qris-note-step"><div class="qris-note-num">1</div><span>Buka aplikasi e-wallet (GoPay, OVO, Dana, dll.)</span></div>
      <div class="qris-note-step"><div class="qris-note-num">2</div><span>Pilih menu <strong>Scan QR / QRIS</strong></span></div>
      <div class="qris-note-step"><div class="qris-note-num">3</div><span>Scan QR code di atas</span></div>
      <div class="qris-note-step"><div class="qris-note-num">4</div><span>Konfirmasi pembayaran <strong><?= formatRupiah($total) ?></strong></span></div>
    </div>

    <a href="<?= APP_URL ?>/shop/order-success.php?order=<?= urlencode($orderId) ?>" class="confirm-btn">
      ✅ Saya Sudah Bayar
    </a>
  </div>
</div>

<script>
// Countdown 15 minutes
let seconds = 14 * 60 + 59;
const cdEl  = document.getElementById('countdown');
const timer = setInterval(() => {
  if (seconds <= 0) { clearInterval(timer); cdEl.textContent='Kedaluwarsa'; return; }
  seconds--;
  const m = Math.floor(seconds/60).toString().padStart(2,'0');
  const s = (seconds%60).toString().padStart(2,'0');
  cdEl.textContent = m + ':' + s;
}, 1000);

// Draw fake QR on canvas
window.onload = function() {
  const canvas = document.getElementById('qrCanvas');
  const ctx    = canvas.getContext('2d');
  const size   = 180;
  const cells  = 25;
  const cell   = size / cells;
  // Seed based on order ID for reproducible pattern
  const seed   = '<?= $orderId ?>'.split('').reduce((a,c) => a + c.charCodeAt(0), 0);
  function seededRand(n) { return ((seed * 9301 + n * 49297) % 233280) / 233280; }
  ctx.fillStyle = '#fff';
  ctx.fillRect(0,0,size,size);
  // QR finder patterns (3 corners)
  function drawFinder(x, y) {
    ctx.fillStyle = '#1A1A2E';
    ctx.fillRect(x, y, 7*cell, 7*cell);
    ctx.fillStyle = '#fff';
    ctx.fillRect(x+cell, y+cell, 5*cell, 5*cell);
    ctx.fillStyle = '#1A1A2E';
    ctx.fillRect(x+2*cell, y+2*cell, 3*cell, 3*cell);
  }
  drawFinder(0, 0);
  drawFinder((cells-7)*cell, 0);
  drawFinder(0, (cells-7)*cell);
  // Data cells
  for (let i=0; i<cells; i++) {
    for (let j=0; j<cells; j++) {
      const inFinder = (i<8&&j<8)||(i<8&&j>=cells-8)||(i>=cells-8&&j<8);
      if (!inFinder) {
        const r = seededRand(i*cells+j+42);
        if (r > 0.45) {
          ctx.fillStyle = '#1A1A2E';
          ctx.fillRect(j*cell+0.5, i*cell+0.5, cell-1, cell-1);
        }
      }
    }
  }
};

function downloadQR() {
  const canvas = document.getElementById('qrCanvas');
  const link = document.createElement('a');
  link.download = 'pawcare-qris.png';
  link.href = canvas.toDataURL();
  link.click();
}
</script>
</body>
</html>
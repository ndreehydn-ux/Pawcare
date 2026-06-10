<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location: ' . APP_URL . '/auth/login.php'); exit; }

$orderId = sanitizeString($_GET['order'] ?? '');
$order   = $orderId
    ? dbRow("SELECT * FROM shop_orders WHERE id = ? AND user_id = ?", [$orderId, (int)$user['id']])
    : null;

if (!$order) {
    header('Location: ' . APP_URL . '/customer/shop.php');
    exit;
}

// Mark as paid if coming from payment confirmation
if (($order['payment_status'] ?? '') === 'pending') {
    dbExec(
        "UPDATE shop_orders SET payment_status = 'paid', status = 'processing', updated_at = NOW() WHERE id = ?",
        [$orderId]
    );
    $order['payment_status'] = 'paid';
    $order['status']         = 'processing';
}

// Clear cart & checkout session after successful order
clearCart();
unset($_SESSION['shop_checkout'], $_SESSION['shop_discount']);

$items = dbRows("SELECT * FROM shop_order_items WHERE order_id = ?", [$orderId]);

$shippingDays = match($order['shipping_method'] ?? 'standard') {
    'express'  => '1 – 2',
    'same_day' => 'Hari ini',
    default    => '3 – 5',
};
$estimatedArrival = match($order['shipping_method'] ?? 'standard') {
    'same_day' => date('d M Y'),
    'express'  => date('d M Y', strtotime('+2 days')),
    default    => date('d M Y', strtotime('+3 days')) . ' – ' . date('d M Y', strtotime('+5 days')),
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Pesanan Berhasil — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/shop.css">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/responsive.css">
  <style>
    body { background: #F8F4F0; font-family: var(--font, 'Poppins', sans-serif); }
    .success-page { min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 0 0 calc(var(--bottom-nav-height, 68px) + 16px); }

    /* Confetti header */
    .success-hero {
      width: 100%; background: linear-gradient(135deg, var(--primary, #E8762B) 0%, #F5A623 100%);
      padding: 48px 24px 40px; text-align: center; position: relative; overflow: hidden;
    }
    .success-hero::before {
      content: ''; position: absolute; inset: 0;
      background: radial-gradient(circle at 70% 30%, rgba(255,255,255,.15) 0%, transparent 60%);
    }
    .success-icon-wrap {
      width: 80px; height: 80px; background: rgba(255,255,255,.2);
      border-radius: 50%; display: flex; align-items: center; justify-content: center;
      margin: 0 auto 16px; backdrop-filter: blur(10px);
      border: 3px solid rgba(255,255,255,.4);
      animation: bounceIn .6s ease both;
    }
    .success-checkmark { font-size: 40px; }
    .success-hero h1 { font-size: 22px; font-weight: 900; color: #fff; margin-bottom: 6px; }
    .success-hero p  { font-size: 13px; color: rgba(255,255,255,.85); }

    /* Paw mascot */
    .success-mascot {
      width: 90px; height: 90px; border-radius: 50%; overflow: hidden;
      border: 4px solid #fff; box-shadow: 0 4px 20px rgba(0,0,0,.15);
      margin: -45px auto 0; position: relative; z-index: 2; background: #FFF5EB;
      display: flex; align-items: center; justify-content: center; font-size: 48px;
    }

    .success-body { width: 100%; padding: 20px; box-sizing: border-box; }

    /* Order card */
    .order-card {
      background: #fff; border-radius: 20px; overflow: hidden;
      box-shadow: 0 4px 24px rgba(0,0,0,.08); margin-bottom: 16px;
      animation: fadeInUp .5s .1s ease both;
    }
    .order-card-header {
      padding: 16px 20px; border-bottom: 1px dashed #E5E7EB;
      display: flex; align-items: center; justify-content: space-between;
    }
    .order-card-header h3 { font-size: 13px; font-weight: 700; color: var(--text-dark, #1A1A2E); }
    .order-status-badge {
      padding: 4px 12px; background: #F0FDF4; color: #16A34A;
      border-radius: 50px; font-size: 11px; font-weight: 700;
    }
    .order-meta { padding: 16px 20px; display: flex; flex-direction: column; gap: 10px; }
    .order-meta-row { display: flex; align-items: flex-start; justify-content: space-between; font-size: 13px; }
    .order-meta-row .label { color: var(--text-muted, #6B7280); }
    .order-meta-row .value { font-weight: 600; color: var(--text-dark, #1A1A2E); text-align: right; max-width: 60%; }
    .order-id-val { font-family: monospace; font-size: 14px; font-weight: 700; color: var(--primary, #E8762B); }

    /* Items list */
    .items-card {
      background: #fff; border-radius: 20px; overflow: hidden;
      box-shadow: 0 4px 24px rgba(0,0,0,.08); margin-bottom: 16px;
      animation: fadeInUp .5s .2s ease both;
    }
    .items-card-header { padding: 14px 20px; border-bottom: 1px solid #F3F4F6; font-size: 13px; font-weight: 700; color: var(--text-dark, #1A1A2E); }
    .item-row { display: flex; gap: 12px; align-items: center; padding: 12px 20px; border-bottom: 1px solid #F9FAFB; }
    .item-row:last-child { border-bottom: none; }
    .item-img { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; background: #F9FAFB; flex-shrink: 0; }
    .item-img-placeholder { width: 52px; height: 52px; border-radius: 10px; background: #F3F4F6; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0; }
    .item-info { flex: 1; min-width: 0; }
    .item-name { font-size: 13px; font-weight: 600; color: var(--text-dark, #1A1A2E); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .item-qty  { font-size: 12px; color: var(--text-muted, #6B7280); margin-top: 2px; }
    .item-subtotal { font-size: 14px; font-weight: 800; color: var(--primary, #E8762B); flex-shrink: 0; }

    /* Price summary */
    .price-card {
      background: #fff; border-radius: 20px; padding: 16px 20px;
      box-shadow: 0 4px 24px rgba(0,0,0,.08); margin-bottom: 16px;
      animation: fadeInUp .5s .25s ease both;
    }
    .price-row { display: flex; justify-content: space-between; font-size: 13px; color: var(--text-muted, #6B7280); margin-bottom: 8px; }
    .price-row.total { font-size: 16px; font-weight: 800; color: var(--text-dark, #1A1A2E); border-top: 1.5px solid #F3F4F6; padding-top: 10px; margin-top: 4px; }
    .price-row.total .val { color: var(--primary, #E8762B); }

    /* Shipping card */
    .shipping-card {
      background: #fff; border-radius: 20px; padding: 16px 20px;
      box-shadow: 0 4px 24px rgba(0,0,0,.08); margin-bottom: 20px;
      animation: fadeInUp .5s .3s ease both;
    }
    .shipping-card h4 { font-size: 13px; font-weight: 700; color: var(--text-muted, #6B7280); text-transform: uppercase; letter-spacing: .8px; margin-bottom: 12px; }
    .shipping-detail-row { display: flex; align-items: flex-start; gap: 8px; font-size: 13px; color: var(--text-secondary, #374151); line-height: 1.6; margin-bottom: 8px; }
    .shipping-detail-row:last-child { margin-bottom: 0; }

    /* Tracking progress */
    .tracking-bar {
      background: var(--primary-pale, #FFF5EB); border-radius: 12px;
      padding: 14px 16px; margin-top: 14px;
      display: flex; align-items: center; gap: 6px; overflow-x: auto; scrollbar-width: none;
    }
    .tracking-bar::-webkit-scrollbar { display: none; }
    .track-step { display: flex; flex-direction: column; align-items: center; gap: 4px; flex-shrink: 0; }
    .track-dot { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; }
    .track-dot.done { background: var(--primary, #E8762B); }
    .track-dot.current { background: var(--primary-pale, #FFF5EB); border: 2px solid var(--primary, #E8762B); animation: pulse 1.5s infinite; }
    .track-dot.pending { background: #F3F4F6; }
    .track-label { font-size: 9px; font-weight: 600; color: var(--text-muted, #6B7280); text-align: center; white-space: nowrap; }
    .track-line { flex: 1; height: 2px; background: var(--border, #E5E7EB); border-radius: 2px; min-width: 20px; }
    .track-line.done { background: var(--primary, #E8762B); }

    /* Impact banner */
    .impact-banner {
      background: linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%);
      border: 1px solid #BBF7D0; border-radius: 16px;
      padding: 14px 16px; display: flex; align-items: center; gap: 12px;
      margin-bottom: 16px; animation: fadeInUp .5s .35s ease both;
    }
    .impact-icon { font-size: 32px; flex-shrink: 0; }
    .impact-text { font-size: 12px; color: #166534; line-height: 1.6; }
    .impact-text strong { font-size: 13px; display: block; margin-bottom: 2px; }

    /* Savings banner */
    .savings-bar {
      background: #fff; border-radius: 16px; padding: 12px 16px;
      display: flex; align-items: center; justify-content: space-between;
      box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 20px;
      animation: fadeInUp .5s .4s ease both;
    }
    .savings-left { font-size: 12px; color: var(--text-muted, #6B7280); }
    .savings-left strong { font-size: 14px; font-weight: 800; color: var(--primary, #E8762B); display: block; }
    .savings-bar-progress { flex: 1; height: 6px; background: #F3F4F6; border-radius: 6px; margin: 0 16px; overflow: hidden; }
    .savings-bar-fill { height: 100%; background: var(--primary, #E8762B); border-radius: 6px; transition: width 1s ease; }
    .savings-right { font-size: 11px; color: var(--text-muted, #6B7280); text-align: right; }
    .savings-right strong { color: #16A34A; font-size: 12px; }

    /* CTA Buttons */
    .cta-group { display: flex; flex-direction: column; gap: 10px; animation: fadeInUp .5s .45s ease both; }
    .btn-home {
      display: flex; align-items: center; justify-content: center; gap: 8px;
      padding: 15px; background: var(--primary, #E8762B); color: #fff;
      border-radius: 16px; font-family: var(--font, 'Poppins', sans-serif);
      font-size: 15px; font-weight: 800; text-decoration: none;
      box-shadow: 0 4px 20px rgba(232,118,43,.35); transition: all .3s ease;
    }
    .btn-home:hover { background: #C55E1A; transform: translateY(-1px); box-shadow: 0 6px 28px rgba(232,118,43,.45); }
    .btn-history {
      display: flex; align-items: center; justify-content: center; gap: 8px;
      padding: 14px; background: #fff; color: var(--text-dark, #1A1A2E);
      border: 2px solid #E5E7EB; border-radius: 16px; font-family: var(--font, 'Poppins', sans-serif);
      font-size: 14px; font-weight: 700; text-decoration: none; transition: all .3s ease;
    }
    .btn-history:hover { border-color: var(--primary, #E8762B); color: var(--primary, #E8762B); }

    @keyframes bounceIn { 0%{transform:scale(.5);opacity:0} 60%{transform:scale(1.1)} 100%{transform:scale(1);opacity:1} }
    @keyframes fadeInUp  { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    @keyframes pulse     { 0%,100%{opacity:1} 50%{opacity:.5} }
  </style>
</head>
<body>
<div class="app-wrapper">
<div class="success-page">

  <!-- Hero -->
  <div class="success-hero">
    <div class="success-icon-wrap">
      <div class="success-checkmark">✅</div>
    </div>
    <h1>Pesanan Berhasil!</h1>
    <p>Terima kasih <?= htmlspecialchars($user['name']) ?>! Kami sedang memproses pesananmu.</p>
  </div>

  <!-- Paw Mascot -->
  <div class="success-mascot">🐶</div>

  <div class="success-body">

    <!-- Order Info -->
    <div class="order-card">
      <div class="order-card-header">
        <h3>Detail Pesanan</h3>
        <span class="order-status-badge">✓ Dikonfirmasi</span>
      </div>
      <div class="order-meta">
        <div class="order-meta-row">
          <span class="label">No. Pesanan</span>
          <span class="value order-id-val"><?= htmlspecialchars($order['id']) ?></span>
        </div>
        <div class="order-meta-row">
          <span class="label">Tanggal Pesan</span>
          <span class="value"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></span>
        </div>
        <div class="order-meta-row">
          <span class="label">Metode Bayar</span>
          <span class="value"><?= strtoupper(htmlspecialchars($order['payment_method'] ?? '-')) ?></span>
        </div>
        <div class="order-meta-row">
          <span class="label">Estimasi Tiba</span>
          <span class="value"><?= $estimatedArrival ?></span>
        </div>
        <div class="order-meta-row">
          <span class="label">Pengiriman</span>
          <span class="value"><?= strtoupper($order['shipping_method'] ?? 'standard') ?> (<?= $shippingDays ?> hari)</span>
        </div>
      </div>
    </div>

    <!-- Item List -->
    <?php if (!empty($items)): ?>
    <div class="items-card">
      <div class="items-card-header">🛒 Produk (<?= count($items) ?> item)</div>
      <?php foreach ($items as $item):
        $iImg = (!empty($item['product_image']) && file_exists(__DIR__ . '/../' . $item['product_image']))
          ? APP_URL . '/' . $item['product_image'] : '';
      ?>
      <div class="item-row">
        <?php if ($iImg): ?>
          <img src="<?= htmlspecialchars($iImg) ?>" class="item-img" alt="<?= htmlspecialchars($item['product_name']) ?>">
        <?php else: ?>
          <div class="item-img-placeholder">🦴</div>
        <?php endif; ?>
        <div class="item-info">
          <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
          <div class="item-qty"><?= (int)$item['qty'] ?> × <?= formatRupiah((int)$item['price']) ?></div>
        </div>
        <div class="item-subtotal"><?= formatRupiah((int)$item['qty'] * (int)$item['price']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Price Breakdown -->
    <div class="price-card">
      <div class="price-row"><span>Subtotal</span><span><?= formatRupiah((int)$order['subtotal']) ?></span></div>
      <div class="price-row"><span>Ongkir (<?= strtoupper($order['shipping_method'] ?? '-') ?>)</span><span><?= formatRupiah((int)$order['shipping_fee']) ?></span></div>
      <div class="price-row"><span>Pajak (11%)</span><span><?= formatRupiah((int)$order['tax_amount']) ?></span></div>
      <?php if ((int)($order['discount'] ?? 0) > 0): ?>
      <div class="price-row" style="color:#16A34A"><span>Diskon</span><span>− <?= formatRupiah((int)$order['discount']) ?></span></div>
      <?php endif; ?>
      <div class="price-row total"><span>Total Dibayar</span><span class="val"><?= formatRupiah((int)$order['total_amount']) ?></span></div>
    </div>

    <!-- Shipping Address -->
    <div class="shipping-card">
      <h4>Alamat Pengiriman</h4>
      <div class="shipping-detail-row">📍 <span><?= htmlspecialchars($order['address'] ?? '-') ?></span></div>
      <div class="shipping-detail-row">📞 <span><?= htmlspecialchars($order['phone'] ?? '-') ?></span></div>
      <?php if (!empty($order['notes'])): ?>
      <div class="shipping-detail-row">📝 <span><?= htmlspecialchars($order['notes']) ?></span></div>
      <?php endif; ?>

      <!-- Tracking bar -->
      <div class="tracking-bar">
        <div class="track-step">
          <div class="track-dot done">✓</div>
          <div class="track-label">Dikonfirmasi</div>
        </div>
        <div class="track-line done"></div>
        <div class="track-step">
          <div class="track-dot done">📦</div>
          <div class="track-label">Diproses</div>
        </div>
        <div class="track-line"></div>
        <div class="track-step">
          <div class="track-dot current">🚚</div>
          <div class="track-label">Dikirim</div>
        </div>
        <div class="track-line"></div>
        <div class="track-step">
          <div class="track-dot pending">🏠</div>
          <div class="track-label">Tiba</div>
        </div>
      </div>
    </div>

    <!-- Savings bar -->
    <?php
      $saved = (int)($order['discount'] ?? 0);
      $nextFreeShip = max(0, 200000 - (int)$order['subtotal']);
      $shipPct = min(100, round((int)$order['subtotal'] / 200000 * 100));
    ?>
    <?php if ($nextFreeShip === 0): ?>
    <div class="savings-bar">
      <div class="savings-left"><strong>Gratis Ongkir!</strong>Kamu memenuhi syarat</div>
      <div class="savings-bar-progress"><div class="savings-bar-fill" style="width:100%"></div></div>
      <div class="savings-right"><strong>✓ Aktif</strong></div>
    </div>
    <?php elseif ($nextFreeShip > 0): ?>
    <div class="savings-bar">
      <div class="savings-left"><strong><?= formatRupiah($nextFreeShip) ?></strong>lagi gratis ongkir</div>
      <div class="savings-bar-progress" id="shipBar"><div class="savings-bar-fill" style="width:0%" data-target="<?= $shipPct ?>%"></div></div>
      <div class="savings-right"><?= $shipPct ?>%</div>
    </div>
    <?php endif; ?>

    <!-- Impact -->
    <div class="impact-banner">
      <div class="impact-icon">🌱</div>
      <div class="impact-text">
        <strong>Dampak Positifmu</strong>
        Setiap pembelian di PawCare membantu 1% donasi ke shelter anjing lokal. Terima kasih telah peduli! 🐾
      </div>
    </div>

    <!-- CTA -->
    <div class="cta-group">
      <a href="<?= APP_URL ?>/customer/home.php" class="btn-home">🏠 Kembali ke Home</a>
      <a href="<?= APP_URL ?>/shop/history.php" class="btn-history">📋 Lihat Riwayat Pesanan</a>
    </div>

  </div>
</div>

<script>
// Animate savings bar
document.addEventListener('DOMContentLoaded', () => {
  const fill = document.querySelector('.savings-bar-fill');
  if (fill) {
    setTimeout(() => { fill.style.width = fill.dataset.target || '0%'; }, 300);
  }
});
</script>
<script src="<?= APP_URL ?>../assets/js/animation.js"></script>
<?php $activePage="shop"; require_once __DIR__.'/../components/navbar.php'; ?>
</div><!-- /app-wrapper -->
</body>
</html>
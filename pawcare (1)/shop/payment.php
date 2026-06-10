<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location: ' . APP_URL . '/auth/login.php'); exit; }

$cart = getCart();
if (empty($cart) || empty($_SESSION['shop_checkout'])) {
    header('Location: ' . APP_URL . '/shop/checkout.php');
    exit;
}

$checkout  = $_SESSION['shop_checkout'];
$subtotal  = getCartTotal();
$discount  = isset($_SESSION['shop_discount']) ? (int)$_SESSION['shop_discount'] : 0;
$shipLabel = $checkout['shipping'] ?? 'standard';
$shipFees  = [
    'standard' => $subtotal >= 200000 ? 0 : 15000,
    'express'  => ($subtotal >= 200000 ? 0 : 15000) + 15000,
    'same_day' => ($subtotal >= 200000 ? 0 : 15000) + 30000,
];
$shipFee = $shipFees[$shipLabel] ?? 15000;
$tax     = (int) round(($subtotal - $discount) * TAX_RATE);
$total   = $subtotal - $discount + $shipFee + $tax;

// ── POST: confirm payment ──────────────────────────────────
if (isPost()) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Request tidak valid.');
        header('Location: ' . APP_URL . '/shop/payment.php'); exit;
    }

    $method = sanitizeString($_POST['payment_method'] ?? '');
    if (!$method) {
        setFlash('error', 'Pilih metode pembayaran.');
        header('Location: ' . APP_URL . '/shop/payment.php'); exit;
    }

    $orderId = generateOrderId('ORD');

    // Try DB insert; on failure, use session-only order (demo mode)
    $dbSuccess = false;
    try {
        $pdo = db();
        $pdo->beginTransaction();

        $pdo->prepare(
            "INSERT INTO shop_orders
             (id, user_id, address, phone, shipping_method, shipping_fee,
              subtotal, discount, tax_amount, total_amount,
              payment_method, payment_status, notes, status, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())"
        )->execute([
            $orderId, (int)$user['id'],
            $checkout['address'] ?? '',
            $checkout['phone']   ?? ($user['phone'] ?? ''),
            $shipLabel, $shipFee, $subtotal, $discount, $tax, $total,
            $method, 'pending', $checkout['notes'] ?? '', 'processing',
        ]);

        foreach ($cart as $item) {
            $pdo->prepare(
                "INSERT INTO shop_order_items (order_id, product_id, product_name, price, qty, subtotal)
                 VALUES (?,?,?,?,?,?)"
            )->execute([
                $orderId, (int)$item['product_id'], $item['name'],
                (int)$item['price'], (int)$item['qty'],
                (int)$item['price'] * (int)$item['qty'],
            ]);
            $pdo->prepare(
                "UPDATE products SET stock = GREATEST(stock - ?, 0), sold = sold + ? WHERE id = ?"
            )->execute([(int)$item['qty'], (int)$item['qty'], (int)$item['product_id']]);
        }

        $pdo->commit();
        $dbSuccess = true;

    } catch (Throwable $e) {
        try { db()->rollBack(); } catch (Throwable $rb) {}
        // DB not available — continue with session-only order (demo mode)
        $dbSuccess = false;
    }

    // Store order in session so order-success can read it even without DB
    $_SESSION['order_' . $orderId] = [
        'id'              => $orderId,
        'user_id'         => $user['id'],
        'address'         => $checkout['address'] ?? '',
        'phone'           => $checkout['phone']   ?? ($user['phone'] ?? ''),
        'shipping_method' => $shipLabel,
        'shipping_fee'    => $shipFee,
        'subtotal'        => $subtotal,
        'discount'        => $discount,
        'tax_amount'      => $tax,
        'total_amount'    => $total,
        'payment_method'  => $method,
        'payment_status'  => 'pending',
        'notes'           => $checkout['notes'] ?? '',
        'status'          => 'processing',
        'created_at'      => date('Y-m-d H:i:s'),
        'items'           => $cart,
    ];

    clearCart();
    unset($_SESSION['shop_checkout'], $_SESSION['shop_discount']);
    $_SESSION['last_order_id'] = $orderId;

    // Routing by method
    if ($method === 'qris') {
        header('Location: ' . APP_URL . '/shop/payment-qris.php?order=' . urlencode($orderId));
        exit;
    }
    if (in_array($method, ['bca', 'mandiri'])) {
        header('Location: ' . APP_URL . '/shop/payment-va.php?order=' . urlencode($orderId) . '&bank=' . urlencode($method));
        exit;
    }
    // GoPay, Dana, OVO, etc. → direct success
    header('Location: ' . APP_URL . '/shop/order-success.php?order=' . urlencode($orderId));
    exit;
}

global $PAYMENT_METHODS;
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Pembayaran — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/shop.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
  <style>
    body { background: #F8F4F0; }
    .pay-page { min-height: 100vh; padding-bottom: 120px; }

    .pay-header { display:flex;align-items:center;gap:12px;padding:14px 20px;background:#fff;border-bottom:1px solid var(--border);position:sticky;top:0;z-index:100; }
    .pay-back { width:36px;height:36px;border-radius:50%;background:var(--bg-input);border:none;font-size:18px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-secondary);text-decoration:none;transition:var(--transition); }
    .pay-back:hover { background:var(--primary-pale);color:var(--primary); }
    .pay-header h2 { flex:1;text-align:center;font-size:16px;font-weight:700;color:var(--primary); }

    /* Steps */
    .steps-bar { display:flex;align-items:center;padding:16px 24px;background:#fff;border-bottom:1px solid var(--border); }
    .step { display:flex;flex-direction:column;align-items:center;gap:4px;flex:1; }
    .step-dot { width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700; }
    .step.done   .step-dot { background:var(--success);color:#fff; }
    .step.active .step-dot { background:var(--primary);color:#fff;box-shadow:0 0 0 4px rgba(232,116,42,.2); }
    .step.idle   .step-dot { background:var(--bg-input);color:var(--text-muted); }
    .step-label { font-size:9px;font-weight:600;text-transform:uppercase;letter-spacing:.5px; }
    .step.done .step-label,.step.active .step-label { color:var(--primary); }
    .step.idle .step-label { color:var(--text-muted); }
    .step-connector { flex:1;height:2px;background:var(--border);margin:0 4px;margin-bottom:16px; }
    .step-connector.done { background:var(--success); }

    /* Total card */
    .total-card {
      background: linear-gradient(135deg,var(--primary),var(--warm-amber));
      margin:16px 20px;border-radius:20px;padding:20px;text-align:center;
      box-shadow:0 6px 24px rgba(232,116,42,.3);
    }
    .total-label { font-size:12px;color:rgba(255,255,255,.8);font-weight:500;margin-bottom:4px; }
    .total-amount { font-size:36px;font-weight:900;color:#fff;line-height:1; }
    .total-items  { font-size:11px;color:rgba(255,255,255,.7);margin-top:6px; }

    /* Payment sections */
    .pay-section { background:#fff;margin:0 20px 12px;border-radius:16px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.05); }
    .pay-section-header {
      display:flex;align-items:center;justify-content:space-between;
      padding:16px 18px;cursor:pointer;transition:var(--transition);
      border-bottom:1px solid transparent;
    }
    .pay-section-header:hover { background:var(--bg-input); }
    .pay-section-header.open  { border-bottom-color:var(--border); }
    .pay-section-title { display:flex;align-items:center;gap:10px;font-size:14px;font-weight:700;color:var(--text-dark); }
    .pay-section-icon { width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px; }
    .chevron { font-size:18px;color:var(--text-muted);transition:transform .3s ease; }
    .chevron.open { transform:rotate(180deg); }
    .pay-section-body { display:none;padding:14px 18px; }
    .pay-section-body.open { display:block; }

    /* Payment method items */
    .pay-method-item {
      display:flex;align-items:center;gap:12px;padding:12px 14px;
      border:1.5px solid var(--border);border-radius:12px;cursor:pointer;
      transition:var(--transition);margin-bottom:8px;
    }
    .pay-method-item:last-child { margin-bottom:0; }
    .pay-method-item.selected { border-color:var(--primary);background:var(--primary-pale); }
    .pay-method-item input[type=radio] { accent-color:var(--primary);flex-shrink:0; }
    .pay-method-logo {
      width:56px;height:28px;object-fit:contain;flex-shrink:0;
      display:flex;align-items:center;justify-content:center;
    }
    .pay-method-logo-text { font-size:13px;font-weight:800;color:var(--text-dark);letter-spacing:.5px; }
    .pay-method-name { font-size:13px;font-weight:600;color:var(--text-dark);flex:1; }
    .pay-method-sub  { font-size:11px;color:var(--text-muted); }
    .pay-method-check { width:20px;height:20px;border-radius:50%;border:2px solid var(--border);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:10px;transition:var(--transition); }
    .pay-method-item.selected .pay-method-check { background:var(--primary);border-color:var(--primary);color:#fff; }

    /* Order mini summary */
    .order-mini { background:#fff;margin:0 20px 12px;border-radius:16px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.05); }
    .order-mini-title { font-size:13px;font-weight:800;color:var(--text-dark);margin-bottom:12px;display:flex;align-items:center;gap:6px; }
    .order-mini-row { display:flex;justify-content:space-between;font-size:12px;color:var(--text-secondary);padding:4px 0; }
    .order-mini-row .v { font-weight:600;color:var(--text-dark); }
    .order-mini-divider { border:none;border-top:1px dashed var(--border);margin:8px 0; }
    .order-mini-total { display:flex;justify-content:space-between;font-size:14px;font-weight:900; }
    .order-mini-total .v { color:var(--primary); }
    .order-mini-addr { font-size:11px;color:var(--text-muted);margin-top:10px;line-height:1.6;padding:8px 12px;background:var(--bg-input);border-radius:8px; }

    /* Submit bar */
    .pay-submit-bar {
      position:fixed;bottom:0;left:50%;transform:translateX(-50%);
      width:100%;max-width:480px;background:#fff;z-index:200;
      border-top:1px solid var(--border);padding:14px 20px 24px;
      box-shadow:0 -8px 24px rgba(0,0,0,.08);
    }
    .pay-submit-btn {
      width:100%;padding:15px;background:var(--primary);color:#fff;
      font-family:var(--font);font-size:15px;font-weight:800;border:none;
      border-radius:999px;cursor:pointer;transition:var(--transition);
      box-shadow:0 4px 20px rgba(232,116,42,.35);
    }
    .pay-submit-btn:hover { background:var(--primary-dark);transform:translateY(-1px); }
    .pay-submit-btn:disabled { opacity:.5;cursor:not-allowed;transform:none;box-shadow:none; }
    .pay-selected-display { text-align:center;font-size:12px;color:var(--text-muted);margin-top:8px; }
    .pay-selected-display strong { color:var(--primary); }

    .security-row { display:flex;align-items:center;gap:8px;padding:10px 20px;font-size:11px;color:var(--text-muted); }

    #toastContainer{position:fixed;bottom:110px;left:50%;transform:translateX(-50%);z-index:999;display:flex;flex-direction:column;gap:8px;width:calc(100% - 40px);max-width:400px;}
    .toast{background:#1a1a2e;color:#fff;padding:12px 16px;border-radius:12px;font-size:13px;font-weight:500;opacity:0;transform:translateY(10px);transition:all .25s ease;}
    .toast.show{opacity:1;transform:translateY(0);}
    .toast.toast-error{background:var(--danger);}
  </style>
</head>
<body>
<div class="pay-page">

  <!-- Header -->
  <div class="pay-header">
    <a class="pay-back" href="<?= APP_URL ?>/shop/checkout.php">←</a>
    <h2>Metode Pembayaran</h2>
    <div style="width:36px"></div>
  </div>

  <!-- Steps -->
  <div class="steps-bar">
    <div class="step done"><div class="step-dot">✓</div><div class="step-label">Keranjang</div></div>
    <div class="step-connector done"></div>
    <div class="step done"><div class="step-dot">✓</div><div class="step-label">Checkout</div></div>
    <div class="step-connector done"></div>
    <div class="step active"><div class="step-dot">3</div><div class="step-label">Bayar</div></div>
  </div>

  <?= renderFlash() ?>

  <!-- Total Card -->
  <div class="total-card animate-fade-in-up">
    <div class="total-label">Total Pembayaran</div>
    <div class="total-amount"><?= formatRupiah($total) ?></div>
    <div class="total-items"><?= count($cart) ?> produk · Pengiriman <?= ucfirst(str_replace('_',' ', $shipLabel)) ?></div>
  </div>

  <form method="POST" action="" id="payForm">
    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

    <!-- E-Wallet -->
    <div class="pay-section animate-fade-in-up">
      <div class="pay-section-header open" onclick="toggleSection(this)">
        <div class="pay-section-title">
          <div class="pay-section-icon" style="background:#FFF0E6">💳</div>
          E-Wallet
        </div>
        <span class="chevron open">⌄</span>
      </div>
      <div class="pay-section-body open">
        <!-- QRIS -->
        <label class="pay-method-item" onclick="selectMethod(this, 'qris')">
          <input type="radio" name="payment_method" value="qris">
          <div class="pay-method-logo"><div class="pay-method-logo-text" style="color:#E8742A">QRIS</div></div>
          <div>
            <div class="pay-method-name">QRIS</div>
            <div class="pay-method-sub">Scan QR semua e-wallet</div>
          </div>
          <div class="pay-method-check">✓</div>
        </label>
        <!-- GoPay -->
        <label class="pay-method-item" onclick="selectMethod(this, 'gopay')">
          <input type="radio" name="payment_method" value="gopay">
          <div class="pay-method-logo"><span style="font-size:20px">🟢</span></div>
          <div>
            <div class="pay-method-name">GoPay</div>
            <div class="pay-method-sub">Bayar lewat aplikasi Gojek</div>
          </div>
          <div class="pay-method-check">✓</div>
        </label>
        <!-- DANA -->
        <label class="pay-method-item" onclick="selectMethod(this, 'dana')">
          <input type="radio" name="payment_method" value="dana">
          <div class="pay-method-logo"><span style="font-size:20px">🔵</span></div>
          <div>
            <div class="pay-method-name">Dana</div>
            <div class="pay-method-sub">Bayar lewat aplikasi Dana</div>
          </div>
          <div class="pay-method-check">✓</div>
        </label>
        <!-- OVO -->
        <label class="pay-method-item" onclick="selectMethod(this, 'ovo')">
          <input type="radio" name="payment_method" value="ovo">
          <div class="pay-method-logo"><div class="pay-method-logo-text" style="color:#4C3494">OVO</div></div>
          <div>
            <div class="pay-method-name">OVO</div>
            <div class="pay-method-sub">Bayar lewat aplikasi OVO</div>
          </div>
          <div class="pay-method-check">✓</div>
        </label>
      </div>
    </div>

    <!-- Virtual Account -->
    <div class="pay-section animate-fade-in-up">
      <div class="pay-section-header" onclick="toggleSection(this)">
        <div class="pay-section-title">
          <div class="pay-section-icon" style="background:#EFF6FF">🏦</div>
          Virtual Account
        </div>
        <span class="chevron">⌄</span>
      </div>
      <div class="pay-section-body">
        <!-- BCA -->
        <label class="pay-method-item" onclick="selectMethod(this, 'bca')">
          <input type="radio" name="payment_method" value="bca">
          <div class="pay-method-logo"><div class="pay-method-logo-text" style="color:#003087">BCA</div></div>
          <div>
            <div class="pay-method-name">BCA Virtual Account</div>
            <div class="pay-method-sub">Bayar via ATM / m-Banking BCA</div>
          </div>
          <div class="pay-method-check">✓</div>
        </label>
        <!-- Mandiri -->
        <label class="pay-method-item" onclick="selectMethod(this, 'mandiri')">
          <input type="radio" name="payment_method" value="mandiri">
          <div class="pay-method-logo"><div class="pay-method-logo-text" style="color:#003090">MDR</div></div>
          <div>
            <div class="pay-method-name">Mandiri Virtual Account</div>
            <div class="pay-method-sub">Bayar via ATM / Livin' Mandiri</div>
          </div>
          <div class="pay-method-check">✓</div>
        </label>
      </div>
    </div>

    <!-- Order Mini Summary -->
    <div class="order-mini animate-fade-in-up">
      <div class="order-mini-title">🧾 Ringkasan</div>
      <div class="order-mini-row"><span>Subtotal</span><span class="v"><?= formatRupiah($subtotal) ?></span></div>
      <div class="order-mini-row"><span>Ongkir (<?= ucfirst(str_replace('_',' ',$shipLabel)) ?>)</span><span class="v"><?= $shipFee === 0 ? 'GRATIS' : formatRupiah($shipFee) ?></span></div>
      <?php if ($discount > 0): ?>
      <div class="order-mini-row" style="color:var(--success)"><span>Diskon</span><span class="v" style="color:var(--success)">−<?= formatRupiah($discount) ?></span></div>
      <?php endif; ?>
      <div class="order-mini-row"><span>PPN (11%)</span><span class="v"><?= formatRupiah($tax) ?></span></div>
      <hr class="order-mini-divider">
      <div class="order-mini-total"><span>Total</span><span class="v"><?= formatRupiah($total) ?></span></div>
      <div class="order-mini-addr">📍 <?= htmlspecialchars($checkout['address'] ?? '-') ?></div>
    </div>

    <!-- Security -->
    <div class="security-row">🔒 Pembayaran aman & terenkripsi SSL. Data kamu terlindungi.</div>

    <!-- Submit bar -->
    <div class="pay-submit-bar">
      <button type="submit" class="pay-submit-btn" id="payBtn" disabled>
        Pilih Metode Pembayaran
      </button>
      <div class="pay-selected-display" id="selectedDisplay" style="display:none">
        Membayar dengan <strong id="selectedName"></strong>
      </div>
    </div>
  </form>
</div>

<div id="toastContainer"></div>

<script>
let selectedMethod = null;

function toggleSection(header) {
  const body    = header.nextElementSibling;
  const chevron = header.querySelector('.chevron');
  const isOpen  = body.classList.contains('open');
  document.querySelectorAll('.pay-section-body').forEach(b => b.classList.remove('open'));
  document.querySelectorAll('.pay-section-header').forEach(h => {
    h.classList.remove('open');
    h.querySelector('.chevron')?.classList.remove('open');
  });
  if (!isOpen) {
    body.classList.add('open');
    header.classList.add('open');
    if (chevron) chevron.classList.add('open');
  }
}

const methodNames = {
  qris:'QRIS', gopay:'GoPay', dana:'Dana', ovo:'OVO',
  bca:'BCA Virtual Account', mandiri:'Mandiri Virtual Account'
};

function selectMethod(label, id) {
  // uncheck all
  document.querySelectorAll('.pay-method-item').forEach(l => l.classList.remove('selected'));
  label.classList.add('selected');
  // ensure the radio inside is checked
  const radio = label.querySelector('input[type=radio]');
  if (radio) radio.checked = true;
  selectedMethod = id;
  const btn = document.getElementById('payBtn');
  btn.disabled = false;
  btn.textContent = 'Bayar Sekarang →';
  const disp = document.getElementById('selectedDisplay');
  const name = document.getElementById('selectedName');
  disp.style.display = 'block';
  name.textContent = methodNames[id] || id;
}

function showToast(msg, type='error') {
  const t = document.createElement('div');
  t.className = 'toast toast-' + type;
  t.textContent = msg;
  document.getElementById('toastContainer').appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 2800);
}

document.getElementById('payForm').addEventListener('submit', function(e) {
  if (!selectedMethod) {
    e.preventDefault();
    showToast('Pilih metode pembayaran dulu!');
    return;
  }
  const btn = document.getElementById('payBtn');
  btn.disabled = true;
  btn.textContent = 'Memproses...';
  // Allow form to submit normally (no e.preventDefault)
});
</script>
</body>
</html>
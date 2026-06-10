<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location:'.APP_URL.'/auth/login.php'); exit; }

$cart = getCart();
if (empty($cart)) { header('Location:'.APP_URL.'/shop/cart.php'); exit; }

global $PAYMENT_METHODS;
$subtotal    = getCartTotal();
$shippingFee = (int)round($subtotal * 0.05);  // service/shipping fee 5%
$tax         = (int)round(($subtotal + $shippingFee) * TAX_RATE);
$grandTotal  = $subtotal + $shippingFee + $tax;  // total_amount stored in DB

if (isPost() && postParam('action') === 'place_order') {
    requireCsrf();
    $address    = postParam('address');
    $payMethod  = postParam('pay_method', 'qris');
    $notes      = postParam('notes', 500);
    if (!$address) { setFlash('error','Masukkan alamat pengiriman.'); header('Location:'.APP_URL.'/shop/checkout.php'); exit; }

    $orderId = generateOrderId('ORD');
    // Columns: subtotal(items), shipping_fee(5%), tax_amount(11%), total_amount(grand total)
    dbExec("INSERT INTO shop_orders (id, user_id, subtotal, shipping_fee, tax_amount, total_amount, shipping_address, payment_method, payment_status, order_status, notes, created_at, updated_at)
            VALUES (?,?,?,?,?,?,?,?,'unpaid','pending',?,NOW(),NOW())",
        [$orderId, $user['id'], $subtotal, $shippingFee, $tax, $grandTotal, $address, $payMethod, $notes]);

    foreach ($cart as $item) {
        $prod = dbRow("SELECT * FROM products WHERE id=?", [$item['product_id']]);
        if ($prod) {
            dbExec("INSERT INTO shop_order_items (order_id, product_id, product_name, price, qty, subtotal) VALUES (?,?,?,?,?,?)",
                [$orderId, $item['product_id'], $item['name'], $item['price'], $item['qty'], $item['price']*$item['qty']]);
            dbExec("UPDATE products SET stock=stock-?, sold=sold+? WHERE id=? AND stock>=?",
                [$item['qty'], $item['qty'], $item['product_id'], $item['qty']]);
        }
    }
    clearCart();

    // Redirect based on payment method
    if ($payMethod === 'qris') {
        header('Location:'.APP_URL.'/shop/payment-qris.php?order='.urlencode($orderId)); exit;
    } elseif (in_array($payMethod, ['bca','mandiri'])) {
        header('Location:'.APP_URL.'/shop/payment-va.php?order='.urlencode($orderId).'&bank='.urlencode($payMethod)); exit;
    } else {
        header('Location:'.APP_URL.'/shop/order-success.php?order='.urlencode($orderId)); exit;
    }
}

$activePage = 'shop';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Checkout — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/shop.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
</head>
<body>
<div class="app-wrapper">
<?= renderFlash() ?>
<header class="page-header">
  <a href="<?= APP_URL ?>/shop/cart.php" class="back-btn">←</a>
  <h2>Checkout</h2>
  <div style="width:36px"></div>
</header>
<form method="POST" action="">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="place_order">
  <div style="padding:16px;padding-bottom:120px;display:flex;flex-direction:column;gap:14px">
    <!-- Order Summary -->
    <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05)">
      <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:12px">Order Summary (<?= count($cart) ?> items)</div>
      <?php foreach ($cart as $item): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px;padding:6px 0;border-bottom:1px solid #F9F5F0">
        <div style="display:flex;gap:10px;align-items:center">
          <div style="width:32px;height:32px;background:#FFF3E6;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0">🦴</div>
          <div>
            <div style="font-size:13px;font-weight:600;color:#1A1108"><?= htmlspecialchars(mb_substr($item['name'],0,28)) ?>...</div>
            <div style="font-size:11px;color:#9B8B7E">x<?= $item['qty'] ?></div>
          </div>
        </div>
        <div style="font-weight:700;color:#E8742A"><?= formatRupiah($item['price']*$item['qty']) ?></div>
      </div>
      <?php endforeach; ?>
      <div style="margin-top:12px;display:flex;flex-direction:column;gap:6px">
        <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E"><span>Subtotal</span><span><?= formatRupiah($subtotal) ?></span></div>
        <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E"><span>Service Fee (5%)</span><span><?= formatRupiah($shippingFee) ?></span></div>
        <div style="display:flex;justify-content:space-between;font-size:12px;color:#9B8B7E"><span>Tax (11%)</span><span><?= formatRupiah($tax) ?></span></div>
        <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;color:#E8742A;border-top:1px solid #F5EAE0;padding-top:10px;margin-top:4px"><span>Total</span><span><?= formatRupiah($grandTotal) ?></span></div>
      </div>
    </div>
    <!-- Shipping Address -->
    <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05)">
      <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:12px">📍 Shipping Address</div>
      <textarea name="address" rows="3" required placeholder="Masukkan alamat lengkap pengiriman..."
        style="width:100%;padding:12px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;resize:none;box-sizing:border-box"
        onfocus="this.style.borderColor='#E8742A'" onblur="this.style.borderColor='#EDE4DA'"></textarea>
    </div>
    <!-- Payment Method -->
    <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05)">
      <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:14px">Payment Method</div>
      <div style="font-size:12px;font-weight:600;color:#9B8B7E;margin-bottom:8px">E-Wallet</div>
      <?php foreach ($PAYMENT_METHODS['ewallet'] as $i=>$pm): ?>
      <label style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid #F5EAE0;cursor:pointer">
        <input type="radio" name="pay_method" value="<?= $pm['id'] ?>" <?= $i===0?'checked':'' ?> style="accent-color:#E8742A;width:17px;height:17px">
        <span style="font-size:14px;font-weight:600;color:#1A1108;text-transform:uppercase"><?= htmlspecialchars($pm['name']) ?></span>
      </label>
      <?php endforeach; ?>
      <div style="font-size:12px;font-weight:600;color:#9B8B7E;margin:12px 0 8px">Virtual Account</div>
      <?php foreach ($PAYMENT_METHODS['virtual_account'] as $pm): ?>
      <label style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid #F5EAE0;cursor:pointer">
        <input type="radio" name="pay_method" value="<?= $pm['id'] ?>" style="accent-color:#E8742A;width:17px;height:17px">
        <span style="font-size:14px;font-weight:600;color:#1A1108"><?= htmlspecialchars($pm['name']) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <!-- Notes -->
    <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05)">
      <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:12px">📝 Notes (Optional)</div>
      <textarea name="notes" rows="2" placeholder="Catatan tambahan untuk pesanan..."
        style="width:100%;padding:12px;border:1.5px solid #EDE4DA;border-radius:12px;font-size:13px;font-family:'Poppins',sans-serif;outline:none;resize:none;box-sizing:border-box"
        onfocus="this.style.borderColor='#E8742A'" onblur="this.style.borderColor='#EDE4DA'"></textarea>
    </div>
    <button type="submit" style="width:100%;background:#E8742A;color:#fff;border:none;border-radius:14px;padding:16px;font-size:15px;font-weight:800;font-family:'Poppins',sans-serif;cursor:pointer;box-shadow:0 4px 16px rgba(232,116,42,.30)">
      Place Order — <?= formatRupiah($grandTotal) ?>
    </button>
    <p style="text-align:center;font-size:11px;color:#9B8B7E;margin-top:-8px">By placing this order you agree to our <a href="<?= APP_URL ?>/profile/terms.php" style="color:#E8742A">Terms &amp; Conditions</a></p>
  </div>
</form>
<?php require_once __DIR__.'/../components/navbar.php'; ?>
</div>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
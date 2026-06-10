<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location:'.APP_URL.'/auth/login.php'); exit; }

// Handle cart actions
if (isPost()) {
    requireCsrf();
    $action = postParam('action');
    if ($action === 'remove') {
        removeFromCart(postInt('product_id'));
        setFlash('success','Produk dihapus dari keranjang.');
    } elseif ($action === 'update') {
        updateCartQty(postInt('product_id'), postInt('qty'));
    } elseif ($action === 'clear') {
        clearCart();
        setFlash('success','Keranjang dikosongkan.');
    }
    header('Location:'.APP_URL.'/shop/cart.php'); exit;
}

$cart  = getCart();
$total = getCartTotal();
$activePage = 'shop';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Cart — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/shop.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-wrapper">
<?= renderFlash() ?>

<header class="page-header">
  <a href="<?= APP_URL ?>/customer/shop.php" class="back-btn">←</a>
  <h2>Shopping Cart</h2>
  <?php if (!empty($cart)): ?>
  <form method="POST" action="" style="margin:0">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="clear">
    <button type="submit" style="background:none;border:none;font-size:12px;color:#9B8B7E;cursor:pointer;font-family:'Poppins',sans-serif;font-weight:600" onclick="return confirm('Kosongkan semua keranjang?')">Clear All</button>
  </form>
  <?php else: ?>
  <div style="width:60px"></div>
  <?php endif; ?>
</header>

<div style="padding:16px;min-height:60vh;padding-bottom:140px">
  <?php if (empty($cart)): ?>
  <div style="text-align:center;padding:60px 20px">
    <div style="font-size:60px;margin-bottom:16px">🛒</div>
    <h3 style="font-size:18px;font-weight:700;color:#1A1108;margin-bottom:8px">Keranjang Kosong</h3>
    <p style="font-size:13px;color:#9B8B7E;margin-bottom:20px">Tambahkan produk favoritmu ke keranjang</p>
    <a href="<?= APP_URL ?>/customer/shop.php" style="display:inline-block;background:#E8742A;color:#fff;padding:12px 28px;border-radius:12px;font-size:14px;font-weight:700;text-decoration:none">Mulai Belanja</a>
  </div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px">
    <?php foreach ($cart as $item): ?>
    <div class="cart-item animate-fade-in-up">
      <div class="cart-item-img" style="background:#FFF3E6;display:flex;align-items:center;justify-content:center;font-size:28px;border-radius:12px;width:72px;height:72px;flex-shrink:0">🦴</div>
      <div class="cart-item-info">
        <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
        <div class="cart-item-price"><?= formatRupiah((int)$item['price']) ?></div>
        <div class="cart-item-actions">
          <form method="POST" action="" style="display:flex;align-items:center;gap:0;background:#F9F5F0;border-radius:20px;overflow:hidden">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
            <button type="submit" name="qty" value="<?= max(1,$item['qty']-1) ?>"
              style="width:32px;height:32px;background:none;border:none;font-size:18px;cursor:pointer;color:#6B5B4E">−</button>
            <span style="min-width:28px;text-align:center;font-size:14px;font-weight:700;color:#1A1108"><?= $item['qty'] ?></span>
            <button type="submit" name="qty" value="<?= $item['qty']+1 ?>"
              style="width:32px;height:32px;background:none;border:none;font-size:18px;cursor:pointer;color:#6B5B4E">+</button>
          </form>
          <form method="POST" action="">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
            <button type="submit" style="background:none;border:none;font-size:20px;color:#C4B4A8;cursor:pointer;transition:.2s" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#C4B4A8'">🗑</button>
          </form>
        </div>
      </div>
      <div style="font-weight:700;color:#E8742A;font-size:14px;flex-shrink:0"><?= formatRupiah((int)$item['price'] * $item['qty']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <!-- Summary -->
  <div style="background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:14px">
    <?php
    $subtotal    = getCartTotal();
    $shippingFee = (int)round($subtotal * 0.05);
    $tax         = (int)round(($subtotal + $shippingFee) * TAX_RATE);
    $grandTotal  = $subtotal + $shippingFee + $tax;
    ?>
    <div style="display:flex;justify-content:space-between;font-size:13px;color:#9B8B7E;margin-bottom:8px"><span>Subtotal</span><span><?= formatRupiah($subtotal) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:13px;color:#9B8B7E;margin-bottom:8px"><span>Service Fee (5%)</span><span><?= formatRupiah($shippingFee) ?></span></div>
    <div style="display:flex;justify-content:space-between;font-size:13px;color:#9B8B7E;margin-bottom:8px"><span>Tax (11%)</span><span><?= formatRupiah($tax) ?></span></div>
    <div style="border-top:1px solid #F5EAE0;padding-top:12px;display:flex;justify-content:space-between;font-size:16px;font-weight:800;color:#1A1108"><span>Total</span><span style="color:#E8742A"><?= formatRupiah($grandTotal) ?></span></div>
  </div>
  <a href="<?= APP_URL ?>/shop/checkout.php" style="display:block;background:#E8742A;color:#fff;padding:15px;border-radius:14px;font-size:15px;font-weight:700;text-align:center;text-decoration:none;box-shadow:0 4px 16px rgba(232,116,42,.30)">Proceed to Checkout →</a>
  <?php endif; ?>
</div>

<?php require_once __DIR__.'/../components/navbar.php'; ?>
</div>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location: ' . APP_URL . '/auth/login.php'); exit; }

$status  = getParam('status', 'all');
$page    = max(1, getInt('page', 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

// Build query
$where  = ['o.user_id = ?'];
$params = [(int)$user['id']];

if ($status !== 'all') {
    $where[]  = 'o.order_status = ?';
    $params[] = $status;
}

$whereSQL = implode(' AND ', $where);

$total = dbCount("SELECT COUNT(*) FROM shop_orders o WHERE $whereSQL", $params);

$orders = dbRows(
    "SELECT o.*,
            (SELECT COUNT(*) FROM shop_order_items i WHERE i.order_id = o.id) AS item_count,
            (SELECT i2.product_name FROM shop_order_items i2 WHERE i2.order_id = o.id LIMIT 1) AS first_item,
            (SELECT i2.product_image FROM shop_order_items i2 WHERE i2.order_id = o.id LIMIT 1) AS first_image
     FROM shop_orders o
     WHERE $whereSQL
     ORDER BY o.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$totalPages = (int) ceil($total / $perPage);

$statusTabs = [
    'all'        => 'Semua',
    'processing' => 'Diproses',
    'shipping'   => 'Dikirim',
    'delivered'  => 'Selesai',
    'cancelled'  => 'Dibatalkan',
];

$statusColors = [
    'processing'     => ['bg' => '#FFF7ED', 'color' => '#E8762B', 'label' => 'Sedang Diproses'],
    'shipping'       => ['bg' => '#EFF6FF', 'color' => '#2563EB', 'label' => 'Dalam Pengiriman'],
    'delivered'      => ['bg' => '#F0FDF4', 'color' => '#16A34A', 'label' => 'Terkirim'],
    'cancelled'      => ['bg' => '#FEF2F2', 'color' => '#DC2626', 'label' => 'Dibatalkan'],
    'pending'        => ['bg' => '#FAFAFA', 'color' => '#6B7280', 'label' => 'Menunggu Pembayaran'],
    'need_process'   => ['bg' => '#FFF7ED', 'color' => '#E8762B', 'label' => 'Perlu Diproses'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Order History — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/shop.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
  <style>
    body { background: #EDE4D8; font-family: var(--font); }
    .history-page { min-height: 100vh; padding-bottom: calc(var(--bottom-nav-height, 64px) + 20px); }

    /* Header */
    .history-header {
      display: flex; align-items: center; gap: 12px;
      padding: 14px 20px; background: #fff;
      border-bottom: 1px solid var(--border);
      position: sticky; top: 0; z-index: 100;
    }
    .history-back {
      width: 36px; height: 36px; border-radius: 50%;
      background: var(--bg-input); border: none; font-size: 18px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; color: var(--text-secondary);
      text-decoration: none; transition: var(--transition);
    }
    .history-back:hover { background: var(--primary-pale); color: var(--primary); }
    .history-header h2 { flex: 1; text-align: center; font-size: 16px; font-weight: 700; color: var(--primary); }

    /* Status Tabs */
    .history-tabs {
      display: flex; gap: 0; overflow-x: auto; scrollbar-width: none;
      background: #fff; border-bottom: 1px solid var(--border);
    }
    .history-tabs::-webkit-scrollbar { display: none; }
    .history-tab {
      flex-shrink: 0; padding: 12px 16px; font-size: 13px; font-weight: 600;
      color: var(--text-muted); text-decoration: none; white-space: nowrap;
      border-bottom: 2.5px solid transparent; transition: var(--transition);
    }
    .history-tab:hover { color: var(--primary); }
    .history-tab.active { color: var(--primary); border-bottom-color: var(--primary); }

    /* Order Cards */
    .history-list { padding: 16px 20px; display: flex; flex-direction: column; gap: 12px; }

    .order-card {
      background: #fff; border-radius: 16px;
      box-shadow: 0 2px 12px rgba(0,0,0,.06);
      overflow: hidden; transition: var(--transition);
    }
    .order-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,.10); transform: translateY(-1px); }

    .order-card-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 12px 16px; border-bottom: 1px solid var(--border);
    }
    .order-id-wrap { display: flex; align-items: center; gap: 8px; }
    .order-shop-icon { font-size: 16px; }
    .order-id { font-size: 12px; font-weight: 700; color: var(--text-dark); font-family: monospace; }
    .order-date { font-size: 11px; color: var(--text-muted); }

    .status-pill {
      padding: 4px 10px; border-radius: 50px;
      font-size: 11px; font-weight: 700;
    }

    .order-card-body { display: flex; gap: 12px; padding: 14px 16px; }
    .order-img-wrap {
      width: 72px; height: 72px; border-radius: 12px;
      overflow: hidden; background: var(--gray-100); flex-shrink: 0;
    }
    .order-img-wrap img {
      width: 100%; height: 100%; object-fit: cover;
      transition: transform .4s ease;
    }
    .order-card:hover .order-img-wrap img { transform: scale(1.06); }
    .order-img-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 28px; }

    .order-info { flex: 1; min-width: 0; }
    .order-item-name { font-size: 13px; font-weight: 600; color: var(--text-dark); margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .order-item-count { font-size: 12px; color: var(--text-muted); margin-bottom: 8px; }
    .order-total { font-size: 16px; font-weight: 800; color: var(--primary); }

    .order-card-footer {
      display: flex; align-items: center; justify-content: space-between;
      padding: 10px 16px; background: #FAFAFA;
      border-top: 1px solid var(--border);
    }
    .order-payment-method { font-size: 11px; color: var(--text-muted); display: flex; align-items: center; gap: 4px; }

    .order-action-row { display: flex; gap: 8px; }
    .btn-order-detail {
      padding: 7px 16px; background: var(--primary-pale); color: var(--primary);
      border: none; border-radius: 50px; font-family: var(--font);
      font-size: 12px; font-weight: 700; cursor: pointer;
      transition: var(--transition); text-decoration: none; display: inline-flex; align-items: center;
    }
    .btn-order-detail:hover { background: var(--primary); color: #fff; }
    .btn-order-reorder {
      padding: 7px 16px; background: #fff; color: var(--text-secondary);
      border: 1.5px solid var(--border); border-radius: 50px; font-family: var(--font);
      font-size: 12px; font-weight: 600; cursor: pointer;
      transition: var(--transition);
    }
    .btn-order-reorder:hover { border-color: var(--primary); color: var(--primary); }

    /* Payment pending banner */
    .pay-now-banner {
      margin: 8px 16px 0;
      background: linear-gradient(90deg, #FFF7ED, #FEF3C7);
      border: 1px solid #FCD34D; border-radius: 10px;
      padding: 10px 14px; display: flex; align-items: center; justify-content: space-between;
      font-size: 12px; color: #92400E;
    }
    .btn-pay-now {
      padding: 6px 14px; background: var(--primary); color: #fff;
      border: none; border-radius: 50px; font-family: var(--font);
      font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none;
      transition: var(--transition);
    }
    .btn-pay-now:hover { background: var(--primary-dark); }

    /* Empty state */
    .empty-history {
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      padding: 60px 24px; text-align: center;
    }
    .empty-history-icon { font-size: 64px; margin-bottom: 16px; }
    .empty-history h3 { font-size: 18px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px; }
    .empty-history p { font-size: 13px; color: var(--text-muted); margin-bottom: 24px; line-height: 1.7; }
    .btn-shop-now {
      padding: 13px 32px; background: var(--primary); color: #fff;
      border-radius: 50px; font-family: var(--font); font-size: 14px; font-weight: 700;
      text-decoration: none; transition: var(--transition);
      box-shadow: 0 4px 16px rgba(232,118,43,.35);
    }
    .btn-shop-now:hover { background: var(--primary-dark); transform: translateY(-1px); }

    /* Pagination */
    .pagination { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 16px 20px 0; }
    .page-btn {
      width: 36px; height: 36px; border-radius: 50%; border: 1.5px solid var(--border);
      display: flex; align-items: center; justify-content: center; font-size: 13px;
      font-weight: 600; text-decoration: none; color: var(--text-secondary);
      transition: var(--transition);
    }
    .page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
    .page-btn:hover:not(.active) { border-color: var(--primary); color: var(--primary); }
    .page-btn.disabled { opacity: .4; pointer-events: none; }

    /* Summary bar */
    .history-summary {
      background: #fff; margin: 0 20px 0; padding: 12px 16px;
      border-radius: 12px; display: flex; align-items: center; justify-content: space-between;
      box-shadow: 0 2px 8px rgba(0,0,0,.05); font-size: 13px; color: var(--text-muted);
    }
    .history-summary strong { color: var(--text-dark); }

    /* Bottom nav */
    
    
    
    .nav-icon { font-size: 22px; }

    /* Toast */
    .toast-container { position: fixed; bottom: 80px; left: 50%; transform: translateX(-50%); z-index: 999; display: flex; flex-direction: column; gap: 8px; }
    .toast { background: #1A1A2E; color: #fff; padding: 12px 20px; border-radius: 50px; font-size: 13px; font-weight: 600; opacity: 0; transform: translateY(10px); transition: all .3s ease; white-space: nowrap; }
    .toast.show { opacity: 1; transform: translateY(0); }
  </style>
</head>
<body>
<div class="app-wrapper">
<div class="history-page">

  <!-- Header -->
  <div class="history-header">
    <a class="history-back" href="<?= APP_URL ?>/customer/shop.php">←</a>
    <h2>Riwayat Pesanan</h2>
    <div style="width:36px"></div>
  </div>

  <!-- Tabs -->
  <div class="history-tabs">
    <?php foreach ($statusTabs as $key => $label): ?>
    <a href="?status=<?= $key ?>"
       class="history-tab <?= $status === $key ? 'active' : '' ?>">
      <?= $label ?>
      <?php if ($key !== 'all'):
        $cnt = dbCount("SELECT COUNT(*) FROM shop_orders WHERE user_id = ? AND order_status = ?", [(int)$user['id'], $key]);
        if ($cnt > 0): ?>
        <span style="background:var(--primary);color:#fff;font-size:9px;padding:1px 5px;border-radius:50px;margin-left:4px"><?= $cnt ?></span>
      <?php endif; endif; ?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Summary -->
  <?php if ($total > 0): ?>
  <div style="padding:12px 20px 0">
    <div class="history-summary">
      <span>Total <strong><?= $total ?></strong> pesanan</span>
      <span>Halaman <?= $page ?>/<?= max(1,$totalPages) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- Order List -->
  <div class="history-list">

    <?php if (empty($orders)): ?>
    <div class="empty-history">
      <div class="empty-history-icon">🛍️</div>
      <h3>Belum ada pesanan</h3>
      <p>Kamu belum pernah melakukan pemesanan<?= $status !== 'all' ? ' dengan status <strong>' . ($statusTabs[$status] ?? $status) . '</strong>' : '' ?>.<br>Yuk belanja sekarang untuk anjing kesayangan kamu!</p>
      <a href="<?= APP_URL ?>/customer/shop.php" class="btn-shop-now">🛒 Belanja Sekarang</a>
    </div>

    <?php else: foreach ($orders as $order):
      $sc      = $statusColors[$order['order_status']] ?? ['bg'=>'#F3F4F6','color'=>'#6B7280','label'=>ucfirst($order['order_status'])];
      $imgSrc  = (!empty($order['first_image']) && file_exists(__DIR__ . '/../' . $order['first_image']))
                   ? APP_URL . '/' . $order['first_image']
                   : '';
      $moreItems = max(0, (int)$order['item_count'] - 1);
      $pmIcons = ['qris'=>'⚡','gopay'=>'🟢','dana'=>'🔵','ovo'=>'🟣','bca'=>'🏦','mandiri'=>'🏦'];
      $pmLabel = strtolower($order['payment_method'] ?? '');
      $pmIcon  = $pmIcons[$pmLabel] ?? '💳';
    ?>

    <div class="order-card animate-fade-in-up">

      <?php if ($order['payment_status'] === 'pending' && $order['order_status'] === 'processing'): ?>
      <div class="pay-now-banner">
        <span>⏳ Menunggu pembayaran</span>
        <a href="<?= APP_URL ?>/shop/payment.php?resume=<?= urlencode($order['id']) ?>" class="btn-pay-now">Bayar Sekarang</a>
      </div>
      <?php endif; ?>

      <!-- Card Header -->
      <div class="order-card-header">
        <div class="order-id-wrap">
          <span class="order-shop-icon">🏪</span>
          <div>
            <div class="order-id"><?= htmlspecialchars($order['id']) ?></div>
            <div class="order-date"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></div>
          </div>
        </div>
        <span class="status-pill" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>">
          <?= $sc['label'] ?>
        </span>
      </div>

      <!-- Card Body -->
      <div class="order-card-body">
        <div class="order-img-wrap">
          <?php if ($imgSrc): ?>
            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Produk"
                 onerror="this.parentElement.innerHTML='<div class=\'order-img-placeholder\'>🦴</div>'">
          <?php else: ?>
            <div class="order-img-placeholder">🦴</div>
          <?php endif; ?>
        </div>
        <div class="order-info">
          <div class="order-item-name">
            <?= htmlspecialchars(mb_strimwidth($order['first_item'] ?? 'Produk PawCare', 0, 36, '...')) ?>
          </div>
          <div class="order-item-count">
            <?= (int)$order['item_count'] ?> item<?= $moreItems > 0 ? " (+$moreItems lainnya)" : '' ?>
          </div>
          <div class="order-total"><?= formatRupiah((int)$order['total_amount']) ?></div>
        </div>
      </div>

      <!-- Card Footer -->
      <div class="order-card-footer">
        <div class="order-payment-method">
          <?= $pmIcon ?> <?= strtoupper(htmlspecialchars($order['payment_method'] ?? '-')) ?>
        </div>
        <div class="order-action-row">
          <?php if (in_array($order['order_status'], ['processing','shipping','pending'])): ?>
          <button class="btn-order-reorder" onclick="copyOrderId('<?= htmlspecialchars($order['id']) ?>')">
            📋 Salin ID
          </button>
          <?php endif; ?>
          <?php if ($order['order_status'] === 'delivered'): ?>
          <button class="btn-order-reorder" onclick="reorder('<?= htmlspecialchars($order['id']) ?>')">
            🔄 Beli Lagi
          </button>
          <?php endif; ?>
          <a href="?detail=<?= urlencode($order['id']) ?>&status=<?= urlencode($status) ?>"
             class="btn-order-detail">Detail →</a>
        </div>
      </div>

      <?php if (isset($_GET['detail']) && $_GET['detail'] === $order['id']): ?>
      <?php
        $items = dbRows(
          "SELECT * FROM shop_order_items WHERE order_id = ?",
          [$order['id']]
        );
      ?>
      <!-- Inline Detail Expand -->
      <div style="border-top:1px solid var(--border);padding:14px 16px;background:#FAFAFA">
        <div style="font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:10px">Produk Dipesan</div>
        <?php foreach ($items as $item): ?>
        <div style="display:flex;gap:10px;align-items:center;margin-bottom:10px">
          <div style="width:44px;height:44px;border-radius:8px;background:var(--gray-100);overflow:hidden;flex-shrink:0">
            <?php
              $iImg = (!empty($item['product_image']) && file_exists(__DIR__ . '/../' . $item['product_image']))
                ? APP_URL . '/' . $item['product_image'] : '';
            ?>
            <?php if ($iImg): ?>
              <img src="<?= htmlspecialchars($iImg) ?>" style="width:100%;height:100%;object-fit:cover" alt="Produk">
            <?php else: ?>
              <div style="display:flex;align-items:center;justify-content:center;height:100%;font-size:20px">🦴</div>
            <?php endif; ?>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-size:12px;font-weight:600;color:var(--text-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($item['product_name']) ?></div>
            <div style="font-size:11px;color:var(--text-muted)"><?= $item['qty'] ?> × <?= formatRupiah((int)$item['price']) ?></div>
          </div>
          <div style="font-size:13px;font-weight:700;color:var(--primary)"><?= formatRupiah((int)$item['qty'] * (int)$item['price']) ?></div>
        </div>
        <?php endforeach; ?>

        <!-- Price breakdown -->
        <div style="border-top:1px solid var(--border);padding-top:12px;margin-top:4px">
          <?php
            $rows = [
              ['Subtotal', formatRupiah((int)$order['subtotal'])],
              ['Ongkir (' . strtoupper($order['shipping_method'] ?? '-') . ')', formatRupiah((int)$order['shipping_fee'])],
              ['Pajak (11%)', formatRupiah((int)$order['tax_amount'])],
            ];
            if ((int)($order['discount'] ?? 0) > 0) {
              $rows[] = ['Diskon', '− ' . formatRupiah((int)$order['discount'])];
            }
          ?>
          <?php foreach ($rows as [$lbl, $val]): ?>
          <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-muted);margin-bottom:6px">
            <span><?= $lbl ?></span><span><?= $val ?></span>
          </div>
          <?php endforeach; ?>
          <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;color:var(--text-dark);border-top:1px solid var(--border);padding-top:8px;margin-top:4px">
            <span>Total</span>
            <span style="color:var(--primary)"><?= formatRupiah((int)$order['total_amount']) ?></span>
          </div>
        </div>

        <!-- Shipping info -->
        <div style="margin-top:14px;background:#fff;border-radius:12px;padding:12px 14px;border:1px solid var(--border)">
          <div style="font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px">Pengiriman</div>
          <div style="font-size:13px;color:var(--text-secondary);line-height:1.7">
            📍 <?= htmlspecialchars($order['address'] ?? '-') ?><br>
            📞 <?= htmlspecialchars($order['phone'] ?? '-') ?><br>
            <?php if (!empty($order['notes'])): ?>
            📝 <?= htmlspecialchars($order['notes']) ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

    </div>

    <?php endforeach; endif; ?>

  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="pagination">
    <a href="?status=<?= $status ?>&page=<?= max(1,$page-1) ?>"
       class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">‹</a>
    <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
    <a href="?status=<?= $status ?>&page=<?= $i ?>"
       class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <a href="?status=<?= $status ?>&page=<?= min($totalPages,$page+1) ?>"
       class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">›</a>
  </div>
  <?php endif; ?>

  <!-- Bottom Nav -->
  <?php $activePage="shop"; require_once __DIR__.'/../components/navbar.php'; ?>

</div>

<div id="toastContainer" class="toast-container"></div>

<script>
function showToast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = 'toast toast-' + type;
  t.textContent = msg;
  document.getElementById('toastContainer').appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 2800);
}

function copyOrderId(id) {
  navigator.clipboard.writeText(id).then(() => {
    showToast('✅ ID pesanan disalin: ' + id);
  }).catch(() => {
    showToast('❌ Gagal menyalin');
  });
}

function reorder(orderId) {
  if (!confirm('Tambahkan produk dari pesanan ini ke keranjang?')) return;
  fetch('<?= APP_URL ?>/shop/reorder.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'order_id=' + encodeURIComponent(orderId) + '&csrf_token=<?= generateCsrfToken() ?>'
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      showToast('✅ Produk ditambahkan ke keranjang!');
      setTimeout(() => window.location.href = '<?= APP_URL ?>/shop/cart.php', 1200);
    } else {
      showToast('❌ ' + (d.message || 'Gagal'), 'error');
    }
  })
  .catch(() => showToast('❌ Koneksi gagal', 'error'));
}
</script>
<script src="<?= APP_URL ?>/assets/js/animation.js"></script>
</body>
</html>
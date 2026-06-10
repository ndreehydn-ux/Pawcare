<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { logoutCustomer(); header('Location: ' . APP_URL . '/auth/login.php'); exit; }

// Handle AJAX add-to-cart
if (isPost() && isset($_POST['action'])) {
    requireCsrf();
    if ($_POST['action'] === 'add_cart') {
        $pid = postInt('product_id');
        $qty = max(1, postInt('qty', 1));
        addToCart($pid, $qty);
        jsonResponse(true, 'Produk ditambahkan ke keranjang.', ['count' => getCartCount()]);
    }
    if ($_POST['action'] === 'toggle_wishlist') {
        jsonResponse(true, 'Wishlist diperbarui.');
    }
}

$category  = getParam('cat', 'all');
$sort      = getParam('sort', 'popular');
$search    = getParam('q', '');
$productId = getInt('product', 0);

$products = getProductsByCategory($category);

if ($search !== '') {
    $products = array_values(array_filter($products,
        fn($p) => stripos($p['name'], $search) !== false
    ));
}

usort($products, function($a, $b) use ($sort) {
    return match($sort) {
        'price_asc'  => ($a['price'] ?? 0) <=> ($b['price'] ?? 0),
        'price_desc' => ($b['price'] ?? 0) <=> ($a['price'] ?? 0),
        'rating'     => ($b['rating'] ?? 0) <=> ($a['rating'] ?? 0),
        default      => ($b['sold'] ?? 0) <=> ($a['sold'] ?? 0),
    };
});

$categories = [
    ['id' => 'all',         'label' => 'All',      'icon' => '🐾'],
    ['id' => 'food',        'label' => 'Makanan',   'icon' => '🍖'],
    ['id' => 'snack',       'label' => 'Camilan',   'icon' => '🦴'],
    ['id' => 'toy',         'label' => 'Mainan',    'icon' => '🎾'],
    ['id' => 'accessories', 'label' => 'Aksesori',  'icon' => '🎀'],
];

$cartCount  = getCartCount();
$detail     = $productId > 0 ? getProductById($productId) : null;
$csrfToken  = generateCsrfToken();

// Image fallback helper
function productImage(array $prod): string {
    $localPath = __DIR__ . '/../' . ($prod['image'] ?? '');
    if (!empty($prod['image']) && file_exists($localPath)) {
        return APP_URL . '/' . htmlspecialchars($prod['image']);
    }
    // Category-based Unsplash fallback
    $fallbacks = [
        'food'        => 'https://images.unsplash.com/photo-1601758124510-52d02ddb7cbd?w=400&q=80',
        'snack'       => 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=400&q=80',
        'toy'         => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=400&q=80',
        'accessories' => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=400&q=80',
    ];
    return $fallbacks[$prod['category'] ?? 'food'] ?? 'https://placehold.co/400x300/FFF5EB/E8742A?text=PawCare';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= $csrfToken ?>">
  <title>Pet Shop — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/shop.css">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>../assets/css/responsive.css">
  <style>
    /* Shop-specific desktop overrides */
    .shop-header        { padding: 16px 20px; background:#fff; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:var(--z-sticky); }
    .shop-header h2     { font-size:20px; font-weight:800; color:var(--text-dark); }
    .shop-promo-strip   { background:linear-gradient(135deg,var(--primary),var(--warm-amber)); color:#fff; padding:12px 20px; display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; }
    .shop-promo-strip code { background:rgba(255,255,255,.25); padding:2px 8px; border-radius:6px; }
    .shop-search-bar    { display:flex; align-items:center; gap:10px; background:#fff; border:1.5px solid var(--border); border-radius:var(--radius-full); padding:10px 16px; margin:12px 20px; }
    .shop-search-bar input { flex:1; border:none; outline:none; font-family:var(--font); font-size:14px; background:transparent; }
    .shop-search-bar form { flex:1; }
    .search-icon        { font-size:16px; color:var(--text-muted); }
    .shop-filter-scroll { display:flex; gap:8px; overflow-x:auto; scrollbar-width:none; padding:0 20px 4px; }
    .shop-filter-scroll::-webkit-scrollbar { display:none; }
    .filter-chip        { display:inline-flex; align-items:center; gap:4px; padding:7px 16px; border-radius:var(--radius-full); background:#fff; border:1.5px solid var(--border); font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; color:var(--text-secondary); transition:var(--transition); white-space:nowrap; }
    .filter-chip.active,
    .filter-chip:hover  { background:var(--primary); color:#fff; border-color:var(--primary); }
    .shop-sort-row      { display:flex; align-items:center; justify-content:space-between; padding:10px 20px; }
    .product-count      { font-size:13px; color:var(--text-muted); }
    .sort-select        { border:1.5px solid var(--border); border-radius:var(--radius-full); padding:6px 14px; font-family:var(--font); font-size:13px; background:#fff; color:var(--text-secondary); cursor:pointer; outline:none; }

    /* Product grid */
    .product-grid       { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; padding:0 20px; padding-bottom:calc(var(--bottom-nav-height)+20px); }
    .product-card       { background:#fff; border-radius:var(--radius-sm); overflow:hidden; cursor:pointer; transition:var(--transition); box-shadow:var(--shadow-xs); text-decoration:none; color:var(--text-primary); position:relative; display:block; }
    .product-card:hover { box-shadow:var(--shadow-md); transform:translateY(-2px); }
    .product-card-img-wrap { height:130px; overflow:hidden; background:var(--gray-100); position:relative; }
    .product-card-img-wrap img { width:100%; height:100%; object-fit:cover; transition:transform .4s ease; }
    .product-card:hover .product-card-img-wrap img { transform:scale(1.06); }
    .product-wishlist-btn { position:absolute; top:8px; right:8px; width:30px; height:30px; border-radius:50%; background:rgba(255,255,255,.9); border:none; display:flex; align-items:center; justify-content:center; font-size:16px; cursor:pointer; z-index:1; transition:var(--transition); }
    .product-wishlist-btn:hover { color:var(--danger); background:#fff; }
    .product-card-body  { padding:10px 12px 12px; }
    .product-card-name  { font-size:12px; font-weight:600; margin-bottom:6px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; line-height:1.4; }
    .product-card-rating { font-size:11px; color:var(--text-muted); margin-bottom:6px; }
    .product-card-price-row { display:flex; align-items:center; justify-content:space-between; gap:4px; }
    .product-add-btn    { width:28px; height:28px; border-radius:8px; background:var(--primary); color:#fff; display:flex; align-items:center; justify-content:center; font-size:18px; cursor:pointer; border:none; transition:var(--transition); flex-shrink:0; font-weight:700; }
    .product-add-btn:hover { background:var(--primary-dark); transform:scale(1.1); }
    .product-badge-wrap { position:absolute; top:8px; left:8px; }
    .product-badge-hot  { background:var(--danger); color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px; }
    .product-badge-new  { background:var(--success); color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px; }

    /* Product detail */
    .product-detail-page { background:#fff; min-height:100vh; padding-bottom:100px; }
    .product-detail-img  { width:100%; height:280px; object-fit:cover; }
    .product-detail-body { padding:20px; }
    .product-detail-name { font-size:18px; font-weight:800; margin-bottom:8px; }
    .product-detail-rating { display:flex; align-items:center; gap:6px; font-size:13px; color:var(--text-muted); margin-bottom:12px; }
    .dot { color:var(--border-strong); }
    .product-detail-price-row { display:flex; align-items:center; gap:10px; margin-bottom:16px; }
    .product-detail-price { font-size:24px; font-weight:800; color:var(--primary); }
    .product-discount-pct { background:var(--danger-bg); color:var(--danger); font-size:12px; font-weight:700; padding:2px 8px; border-radius:6px; }
    .product-detail-info-rows { display:flex; flex-direction:column; gap:8px; margin-bottom:16px; background:var(--bg-input); border-radius:var(--radius-sm); padding:14px; }
    .product-info-row { display:flex; justify-content:space-between; font-size:13px; }
    .product-detail-desc-section h4 { font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; margin-bottom:8px; color:var(--text-muted); }
    .product-detail-desc-section p  { font-size:13px; color:var(--text-secondary); line-height:1.7; }
    .product-qty-row { display:flex; align-items:center; gap:16px; margin:20px 0; }
    .qty-ctrl { display:flex; align-items:center; background:var(--bg-input); border-radius:var(--radius-full); overflow:hidden; }
    .qty-ctrl button { width:36px; height:36px; background:none; border:none; font-size:20px; cursor:pointer; color:var(--text-secondary); transition:var(--transition); }
    .qty-ctrl button:hover { background:var(--primary-pale); color:var(--primary); }
    .qty-ctrl input { width:48px; text-align:center; border:none; background:none; font-family:var(--font); font-size:15px; font-weight:700; outline:none; }
    .product-add-to-cart-btn { width:100%; padding:15px; background:var(--primary); color:#fff; border:none; border-radius:var(--radius-full); font-family:var(--font); font-size:15px; font-weight:700; cursor:pointer; transition:var(--transition); box-shadow:var(--shadow-orange); }
    .product-add-to-cart-btn:hover { background:var(--primary-dark); transform:translateY(-1px); }
    .product-add-to-cart-btn:disabled { opacity:.45; cursor:not-allowed; transform:none; box-shadow:none; }
  </style>
</head>
<body>
<div class="app-wrapper">

<?php if ($detail): ?>
<!-- ── Product Detail ── -->
<div class="product-detail-page">
  <div class="page-header" style="position:sticky;top:0;z-index:200;">
    <button class="back-btn" onclick="history.back()">←</button>
    <h2>Detail Produk</h2>
    <a href="<?= APP_URL ?>/shop/cart.php" class="topbar-icon-btn">
      🛒<?php if ($cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
    </a>
  </div>
  <img src="<?= productImage($detail) ?>"
       alt="<?= htmlspecialchars($detail['name']) ?>"
       class="product-detail-img"
       onerror="this.src='https://placehold.co/800x400/FFF5EB/E8742A?text=PawCare'">
  <div class="product-detail-body">
    <?php if (!empty($detail['badge'])): ?>
    <span class="product-badge-hot" style="display:inline-block;margin-bottom:8px"><?= htmlspecialchars($detail['badge']) ?></span>
    <?php endif; ?>
    <h2 class="product-detail-name"><?= htmlspecialchars($detail['name']) ?></h2>
    <div class="product-detail-rating">
      <span>⭐ <?= htmlspecialchars((string)($detail['rating'] ?? '4.5')) ?></span>
      <span class="dot">·</span>
      <span><?= number_format((int)($detail['reviews'] ?? 0)) ?> reviews</span>
      <span class="dot">·</span>
      <span><?= number_format((int)($detail['sold'] ?? 0)) ?> terjual</span>
    </div>
    <div class="product-detail-price-row">
      <span class="product-detail-price"><?= formatRupiah((int)$detail['price']) ?></span>
      <?php if (!empty($detail['old_price'])): ?>
      <span class="product-old-price"><?= formatRupiah((int)$detail['old_price']) ?></span>
      <span class="product-discount-pct">-<?= round((1 - $detail['price'] / $detail['old_price']) * 100) ?>%</span>
      <?php endif; ?>
    </div>
    <div class="product-detail-info-rows">
      <div class="product-info-row">
        <span>📦 Stok</span>
        <span><?= (int)($detail['stock'] ?? 0) > 0 ? ((int)$detail['stock']) . ' tersisa' : '<span style="color:var(--danger)">Habis</span>' ?></span>
      </div>
      <div class="product-info-row">
        <span>🏷 Kategori</span>
        <span><?= ucfirst(htmlspecialchars($detail['category'] ?? '-')) ?></span>
      </div>
    </div>
    <div class="product-detail-desc-section">
      <h4>Description</h4>
      <p><?= htmlspecialchars($detail['description'] ?? '') ?></p>
    </div>
    <div class="product-qty-row">
      <span>Qty:</span>
      <div class="qty-ctrl">
        <button type="button" onclick="changeQty(-1)">−</button>
        <input type="number" id="qtyInput" value="1" min="1" max="<?= (int)($detail['stock'] ?? 99) ?>">
        <button type="button" onclick="changeQty(1)">+</button>
      </div>
    </div>
    <button class="product-add-to-cart-btn"
            onclick="addToCart(<?= (int)$detail['id'] ?>)"
            <?= (int)($detail['stock'] ?? 0) <= 0 ? 'disabled' : '' ?>>
      🛒 Tambah ke Keranjang
    </button>
  </div>
</div>

<?php else: ?>
<!-- ── Shop List ── -->
<div class="shop-header">
  <h2>Pet Shop</h2>
  <a href="<?= APP_URL ?>/shop/cart.php" class="topbar-icon-btn">
    🛒<?php if ($cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
  </a>
</div>

<div class="shop-promo-strip">
  <span>🎉</span>
  <strong>Diskon 20% Pesanan Pertama!</strong>
  <span>Kode: <code>PAWCARE20</code></span>
  <span>🐾</span>
</div>

<div class="shop-search-bar">
  <span class="search-icon">🔍</span>
  <form method="GET" action="">
    <?php if ($category !== 'all'): ?>
    <input type="hidden" name="cat" value="<?= htmlspecialchars($category) ?>">
    <?php endif; ?>
    <input type="text" name="q"
           value="<?= htmlspecialchars($search) ?>"
           placeholder="Cari makanan, mainan..."
           autocomplete="off">
  </form>
</div>

<div class="shop-filter-scroll">
  <?php foreach ($categories as $cat): ?>
  <a href="?cat=<?= $cat['id'] ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
     class="filter-chip <?= $category === $cat['id'] ? 'active' : '' ?>">
    <?= $cat['icon'] ?> <?= $cat['label'] ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="shop-sort-row">
  <span class="product-count"><?= count($products) ?> produk</span>
  <form method="GET" action="" id="sortForm">
    <input type="hidden" name="cat" value="<?= htmlspecialchars($category) ?>">
    <?php if ($search !== ''): ?>
    <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
    <?php endif; ?>
    <select name="sort" class="sort-select" onchange="document.getElementById('sortForm').submit()">
      <option value="popular"    <?= $sort === 'popular'    ? 'selected' : '' ?>>Terpopuler</option>
      <option value="rating"     <?= $sort === 'rating'     ? 'selected' : '' ?>>Rating</option>
      <option value="price_asc"  <?= $sort === 'price_asc'  ? 'selected' : '' ?>>Harga Terendah</option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
    </select>
  </form>
</div>

<div class="product-grid">
  <?php if (empty($products)): ?>
  <div class="empty-state" style="grid-column:1/-1">
    <div style="font-size:48px">🔍</div>
    <h3>Produk tidak ditemukan</h3>
    <p>Coba kata kunci lain atau kategori berbeda.</p>
    <a href="?cat=all" class="btn-primary-sm">Lihat Semua</a>
  </div>
  <?php else: ?>
  <?php foreach ($products as $p): ?>
  <a href="?product=<?= (int)$p['id'] ?>" class="product-card fade-up">
    <div class="product-card-img-wrap">
      <img src="<?= productImage($p) ?>"
           alt="<?= htmlspecialchars($p['name']) ?>"
           loading="lazy"
           onerror="this.parentElement.innerHTML='<div class=\'product-img-placeholder\'>🦴</div>'">
      <?php if (!empty($p['badge'])): ?>
      <div class="product-badge-wrap">
        <span class="product-badge-hot"><?= htmlspecialchars($p['badge']) ?></span>
      </div>
      <?php endif; ?>
      <button class="product-wishlist-btn"
              type="button"
              onclick="event.preventDefault(); toggleWishlist(<?= (int)$p['id'] ?>, this)"
              title="Wishlist">♡</button>
    </div>
    <div class="product-card-body">
      <p class="product-card-name"><?= htmlspecialchars($p['name']) ?></p>
      <div class="product-card-rating">⭐ <?= htmlspecialchars((string)($p['rating'] ?? '4.5')) ?> <span>(<?= number_format((int)($p['sold'] ?? 0)) ?>)</span></div>
      <div class="product-card-price-row">
        <div>
          <span class="product-price"><?= formatRupiah((int)$p['price']) ?></span>
          <?php if (!empty($p['old_price'])): ?>
          <br><span class="product-old-price"><?= formatRupiah((int)$p['old_price']) ?></span>
          <?php endif; ?>
        </div>
        <button class="product-add-btn"
                type="button"
                onclick="event.preventDefault(); addToCart(<?= (int)$p['id'] ?>)">+</button>
      </div>
    </div>
  </a>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- ── Bottom Nav ── -->
<?php $activePage = 'shop'; require_once __DIR__.'/../components/navbar.php'; ?>

</div><!-- .app-wrapper -->

<div id="toastContainer" class="toast-container"></div>

<script>
const CSRF    = '<?= $csrfToken ?>';
const APP_URL = '<?= APP_URL ?>';

function showToast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = 'toast toast-' + type;
  t.textContent = msg;
  document.getElementById('toastContainer').appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 2800);
}

function addToCart(productId, qty = 1) {
  const btn = event.currentTarget;
  if (btn) { btn.textContent = '…'; btn.disabled = true; }
  const fd = new FormData();
  fd.append('action', 'add_cart');
  fd.append('product_id', productId);
  fd.append('qty', qty);
  fd.append('csrf_token', CSRF);
  fetch(APP_URL + '/customer/shop.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => {
      if (btn) { btn.textContent = '+'; btn.disabled = false; }
      if (d.success) {
        showToast('✅ Ditambahkan ke keranjang!');
        document.querySelectorAll('.cart-badge').forEach(b => b.textContent = d.data.count);
      } else {
        showToast('❌ ' + (d.message || 'Gagal'), 'error');
      }
    })
    .catch(() => {
      if (btn) { btn.textContent = '+'; btn.disabled = false; }
      showToast('❌ Koneksi gagal', 'error');
    });
}

function toggleWishlist(id, btn) {
  const isLoved = btn.textContent === '❤️';
  btn.textContent = isLoved ? '♡' : '❤️';
  showToast(isLoved ? 'Dihapus dari wishlist' : '❤️ Ditambahkan ke wishlist');
}

function changeQty(delta) {
  const input = document.getElementById('qtyInput');
  if (!input) return;
  const newVal = parseInt(input.value) + delta;
  if (newVal >= 1 && newVal <= parseInt(input.max || 99)) input.value = newVal;
}

window.showToast = showToast;
</script>
<script src="<?= APP_URL ?>../assets/js/animation.js"></script>
</body>
</html>
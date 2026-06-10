<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();
$admin = getCurrentAdmin();

// Handle actions
if (isPost()) {
    $action = postParam('action');
    if ($action === 'add') {
        $new = [
            'id'       => time(),
            'name'     => postParam('name'),
            'category' => postParam('category'),
            'price'    => postInt('price'),
            'stock'    => postInt('stock'),
            'description'=> postParam('description'),
            'image'    => 'https://placehold.co/200x200/FFF3E0/E8742A?text=Product',
            'rating'   => 5.0, 'reviews'=>0, 'badge'=>postParam('badge'),
        ];
        $_SESSION['custom_products'][] = $new;
        setFlash('success', 'Produk "'.$new['name'].'" berhasil ditambahkan.');
    } elseif ($action === 'delete') {
        $delId = postInt('product_id');
        if (isset($_SESSION['custom_products'])) {
            $_SESSION['custom_products'] = array_values(array_filter($_SESSION['custom_products'], fn($p)=>$p['id']!=$delId));
        }
        setFlash('success', 'Produk berhasil dihapus.');
    } elseif ($action === 'toggle_status') {
        // Toggle product active status in session
        $delId = postInt('product_id');
        setFlash('info', 'Status produk diperbarui.');
    }
    header('Location: '.$_SERVER['REQUEST_URI']); exit;
}

$products       = array_merge($DUMMY_PRODUCTS ?? [], $_SESSION['custom_products'] ?? []);
$filterCategory = getParam('category', 'all');
$search         = getParam('q', '');

if ($filterCategory !== 'all') {
    $products = array_values(array_filter($products, fn($p) => ($p['category']??'')===$filterCategory));
}
if ($search) {
    $products = array_values(array_filter($products, fn($p) => stripos($p['name']??'',$search)!==false));
}

$totalRevenue = array_sum(array_map(fn($p)=>($p['price']??0)*($p['reviews']??1)*2, $DUMMY_PRODUCTS??[]));
$lowStock     = count(array_filter($DUMMY_PRODUCTS??[], fn($p)=>($p['stock']??0)<10));
$categories   = array_unique(array_column($DUMMY_PRODUCTS??[], 'category'));

$pageTitle     = 'Shop Management — PawCare Admin';
$activeSection = 'shop';
include __DIR__.'/_head.php';
?>

<div class="admin-topbar">
  <button onclick="openSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="admin-topbar-title">🛍️ Shop Management</div>
  <button onclick="document.getElementById('addModal').classList.add('open')" class="admin-btn primary sm" style="margin-left:auto">+ Add Product</button>
</div>

<div class="admin-tabs">
  <button class="admin-tab active">Product Catalog</button>
  <a href="<?= APP_URL ?>/admin/bookings.php?service=grooming" class="admin-tab">Order Management</a>
</div>

<div class="admin-content">
  <?= renderFlash() ?>

  <!-- Summary -->
  <div class="admin-stats-row">
    <div class="admin-stat-card"><div class="stat-icon orange">📦</div><div class="stat-value"><?= count($DUMMY_PRODUCTS??[]) ?></div><div class="stat-label">Total Products</div></div>
    <div class="admin-stat-card"><div class="stat-icon blue">📋</div><div class="stat-value"><?= $ADMIN_STATS['shop']['total_orders']??148 ?></div><div class="stat-label">Orders Today</div></div>
    <div class="admin-stat-card"><div class="stat-icon red">⚠️</div><div class="stat-value"><?= $lowStock ?></div><div class="stat-label">Low Stock</div></div>
    <div class="admin-stat-card"><div class="stat-icon green">💰</div><div class="stat-value" style="font-size:14px"><?= formatRupiah($ADMIN_STATS['shop']['total_revenue']??2450000) ?></div><div class="stat-label">Revenue</div></div>
  </div>

  <!-- Filters -->
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center">
    <form method="GET" style="flex:1;max-width:300px">
      <div class="input-wrap">
        <span class="input-icon">🔍</span>
        <input type="text" name="q" class="form-control" placeholder="Cari produk..." value="<?= htmlspecialchars($search) ?>">
      </div>
    </form>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a href="?category=all" style="padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;border:1.5px solid <?= $filterCategory==='all'?'#E8742A':'#EDE4DA' ?>;background:<?= $filterCategory==='all'?'#E8742A':'#fff' ?>;color:<?= $filterCategory==='all'?'#fff':'#9B8B7E' ?>">All</a>
      <?php foreach($categories as $cat): ?>
      <a href="?category=<?= urlencode($cat) ?>" style="padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;border:1.5px solid <?= $filterCategory===$cat?'#E8742A':'#EDE4DA' ?>;background:<?= $filterCategory===$cat?'#E8742A':'#fff' ?>;color:<?= $filterCategory===$cat?'#fff':'#9B8B7E' ?>"><?= htmlspecialchars(ucwords(str_replace('_',' ',$cat))) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Product table -->
  <div class="admin-card" style="padding:0">
    <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0;display:flex;justify-content:space-between;align-items:center">
      <div class="admin-card-title">Product Catalog</div>
      <span style="font-size:12px;color:#9B8B7E"><?= count($products) ?> produk</span>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Rating</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($products as $p): $low = ($p['stock']??0) < 10; ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <img src="<?= htmlspecialchars($p['image']??'') ?>"
                     style="width:44px;height:44px;border-radius:10px;object-fit:cover;background:#FFF3E6"
                     onerror="this.src='https://placehold.co/44x44/FFF3E0/E8742A?text=🐾'">
                <div>
                  <div style="font-size:13px;font-weight:700;color:#1A1108;max-width:200px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><?= htmlspecialchars($p['name']) ?></div>
                  <?php if (!empty($p['badge'])): ?>
                  <span style="font-size:9px;background:#FF4D4F;color:#fff;padding:1px 6px;border-radius:4px"><?= htmlspecialchars($p['badge']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td><span style="font-size:11px;padding:3px 10px;border-radius:20px;background:#FFF3E6;color:#E8742A;font-weight:600"><?= htmlspecialchars(ucwords(str_replace('_',' ',$p['category']??'-'))) ?></span></td>
            <td style="font-weight:700;color:#E8742A"><?= formatRupiah((int)($p['price']??0)) ?></td>
            <td>
              <span style="font-size:13px;font-weight:700;color:<?= $low?'#DC2626':'#155724' ?>">
                <?= (int)($p['stock']??0) ?>
                <?= $low?'<span style="font-size:10px;background:#FEF2F2;color:#DC2626;padding:1px 5px;border-radius:4px;margin-left:4px">Low</span>':'' ?>
              </span>
            </td>
            <td style="color:#F5A623;font-weight:700">★ <?= number_format((float)($p['rating']??0),1) ?></td>
            <td><span style="font-size:11px;padding:3px 10px;border-radius:20px;background:#D4EDDA;color:#155724;font-weight:600">Active</span></td>
            <td>
              <div style="display:flex;gap:6px">
                <button onclick="editProduct(<?= htmlspecialchars(json_encode($p)) ?>)" class="admin-btn secondary sm">Edit</button>
                <form method="POST" style="display:inline" onsubmit="return confirm('Hapus produk ini?')">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <button type="submit" class="admin-btn danger sm">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($products)): ?>
          <tr><td colspan="7" style="text-align:center;padding:40px;color:#9B8B7E">Tidak ada produk ditemukan.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Product Modal -->
<div class="admin-modal-overlay" id="addModal">
  <div class="admin-modal" style="max-width:560px">
    <div class="admin-modal-header">
      <h3>➕ Add New Product</h3>
      <button class="admin-modal-close" onclick="document.getElementById('addModal').classList.remove('open')">✕</button>
    </div>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group" style="grid-column:span 2">
          <label class="form-label">Nama Produk</label>
          <input type="text" name="name" class="form-control" required placeholder="Nama produk">
        </div>
        <div class="form-group">
          <label class="form-label">Kategori</label>
          <select name="category" class="form-control" required>
            <option value="dog_food">Dog Food</option>
            <option value="dog_snack">Dog Snack</option>
            <option value="dog_toys">Dog Toys</option>
            <option value="dog_accessories">Dog Accessories</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Badge</label>
          <select name="badge" class="form-control">
            <option value="">Tidak ada</option>
            <option value="HOT SALE">HOT SALE</option>
            <option value="NEW">NEW</option>
            <option value="BEST">BEST</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Harga (Rp)</label>
          <input type="number" name="price" class="form-control" required min="0" placeholder="75000">
        </div>
        <div class="form-group">
          <label class="form-label">Stok</label>
          <input type="number" name="stock" class="form-control" required min="0" placeholder="50">
        </div>
        <div class="form-group" style="grid-column:span 2">
          <label class="form-label">Deskripsi</label>
          <textarea name="description" class="form-control" rows="3" placeholder="Deskripsi produk..."></textarea>
        </div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px">
        <button type="button" class="admin-btn secondary" onclick="document.getElementById('addModal').classList.remove('open')">Batal</button>
        <button type="submit" class="admin-btn primary">Simpan Produk</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit modal -->
<div class="admin-modal-overlay" id="editModal">
  <div class="admin-modal" style="max-width:400px">
    <div class="admin-modal-header">
      <h3>✏️ Edit Product</h3>
      <button class="admin-modal-close" onclick="document.getElementById('editModal').classList.remove('open')">✕</button>
    </div>
    <div id="editModalBody"></div>
  </div>
</div>

<script>
function editProduct(p) {
  document.getElementById('editModalBody').innerHTML =
    '<div style="font-size:13px">' +
    '<p><strong>'+p.name+'</strong></p>' +
    '<p style="color:#9B8B7E;margin:4px 0">Rp '+parseInt(p.price).toLocaleString('id-ID')+' | Stok: '+p.stock+'</p>' +
    '<p style="margin-top:12px;color:#9B8B7E;font-size:12px">Edit tersambung ke backend API. Data dummy dari config bersifat read-only.</p>' +
    '</div>';
  document.getElementById('editModal').classList.add('open');
}
</script>
<?php include __DIR__.'/_foot.php'; ?>
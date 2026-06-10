<?php
/**
 * PawCare — Product Card Component
 *
 * Usage: renderProductCard($product);
 *
 * Keys: id, name, category, price, old_price(opt), image,
 *       rating, reviews(opt), badge(opt), stock, sold(opt)
 */

function renderProductCard(array $p, bool $showWishlist = true): void {
  $id       = (int)  ($p['id']       ?? 0);
  $name     = htmlspecialchars($p['name']     ?? '');
  $price    = (int)  ($p['price']    ?? 0);
  $oldPrice = isset($p['old_price']) && $p['old_price'] ? (int)$p['old_price'] : null;
  $image    = htmlspecialchars($p['image']    ?? '');
  $rating   = (float)($p['rating']   ?? 0);
  $badge    = trim($p['badge']  ?? '');
  $stock    = (int)  ($p['stock']    ?? 0);
  $sold     = (int)  ($p['sold']     ?? 0);

  $discount = ($oldPrice && $oldPrice > $price)
    ? round((1 - $price / $oldPrice) * 100) : 0;

  $fallbackImgs = [
    'food'        => 'https://images.unsplash.com/photo-1601758174114-e711c0cbaa69?w=300&q=75',
    'snack'       => 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=300&q=75',
    'toy'         => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=300&q=75',
    'accessories' => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=300&q=75',
  ];
  $imgSrc = $image ?: ($fallbackImgs[$p['category'] ?? 'food'] ?? 'https://placehold.co/200x200/FFF3E0/E8742A?text=🐾');
?>
<div class="product-card" data-id="<?= $id ?>">
  <div class="product-card__img-wrap">
    <img src="<?= $imgSrc ?>" alt="<?= $name ?>"
         loading="lazy" class="product-card__img"
         onerror="this.src='https://placehold.co/200x200/FFF3E0/E8742A?text=🐾'">

    <?php if ($badge): ?>
      <span class="product-card__badge badge--<?= strtolower(str_replace([' ','/'],'_',$badge)) ?>">
        <?= htmlspecialchars($badge) ?>
      </span>
    <?php endif; ?>

    <?php if ($discount > 0): ?>
      <span class="product-card__disc">-<?= $discount ?>%</span>
    <?php endif; ?>

    <?php if ($showWishlist): ?>
      <button class="product-card__wish"
              onclick="event.stopPropagation();pcToggleWishlist(<?= $id ?>,this)"
              aria-label="Wishlist">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#E8742A" stroke-width="2.2">
          <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
        </svg>
      </button>
    <?php endif; ?>
  </div>

  <div class="product-card__body">
    <p class="product-card__name"><?= $name ?></p>

    <?php if ($rating > 0): ?>
      <div class="product-card__rating">
        <span class="pc-star">★</span>
        <span class="pc-rval"><?= number_format($rating, 1) ?></span>
        <?php if ($sold): ?>
          <span class="pc-sold"><?= $sold >= 1000 ? round($sold/1000,1).'k' : $sold ?> terjual</span>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="product-card__prices">
      <span class="pc-price">Rp <?= number_format($price, 0, ',', '.') ?></span>
      <?php if ($oldPrice): ?>
        <span class="pc-orig">Rp <?= number_format($oldPrice, 0, ',', '.') ?></span>
      <?php endif; ?>
    </div>
  </div>

  <button class="product-card__add"
          onclick="pcAddToCart(<?= $id ?>, this)"
          <?= $stock <= 0 ? 'disabled' : '' ?>
          aria-label="Add to cart">
    <?= $stock <= 0 ? 'Habis' : '+' ?>
  </button>
</div>
<?php
}

/* Mini card for home page horizontal scroll */
function renderProductCardMini(array $p): void {
  $id     = (int)($p['id'] ?? 0);
  $name   = htmlspecialchars($p['name']  ?? '');
  $price  = (int)($p['price'] ?? 0);
  $old    = isset($p['old_price']) && $p['old_price'] ? (int)$p['old_price'] : null;
  $badge  = $p['badge'] ?? '';
  $rating = (float)($p['rating'] ?? 0);
  $fallback = [
    'food'=>'https://images.unsplash.com/photo-1601758174114-e711c0cbaa69?w=300&q=75',
    'snack'=>'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=300&q=75',
    'toy'=>'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=300&q=75',
    'accessories'=>'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=300&q=75',
  ];
  $img = ($p['image'] ?? '') ?: ($fallback[$p['category'] ?? 'food'] ?? '');
?>
<a href="<?= APP_URL ?>/customer/shop.php?product=<?= $id ?>" class="product-mini">
  <div class="product-mini__img">
    <img src="<?= htmlspecialchars($img) ?>" alt="<?= $name ?>" loading="lazy"
         onerror="this.parentElement.innerHTML='<div class=pmi-ph>🦴</div>'">
    <?php if ($badge): ?>
      <span class="product-mini__badge"><?= htmlspecialchars($badge) ?></span>
    <?php endif; ?>
  </div>
  <div class="product-mini__info">
    <p class="product-mini__name"><?= htmlspecialchars(mb_substr($name,0,28)) ?>…</p>
    <div class="product-mini__price-row">
      <span class="pc-price sm">Rp <?= number_format($price,0,',','.') ?></span>
      <?php if ($old): ?><span class="pc-orig sm">Rp <?= number_format($old,0,',','.') ?></span><?php endif; ?>
    </div>
    <?php if ($rating): ?><div class="product-mini__rating">★ <?= number_format($rating,1) ?></div><?php endif; ?>
  </div>
</a>
<?php
}
?>

<style>
/* ─── Full product card ─────────────────────────────── */
.product-card {
  background: #fff;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0,0,0,.06);
  border: 1.5px solid #F5EAE0;
  transition: transform .25s, box-shadow .25s;
  display: flex;
  flex-direction: column;
  cursor: pointer;
}
.product-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 22px rgba(232,116,42,.13);
}
.product-card__img-wrap {
  position: relative;
  width: 100%;
  padding-top: 90%;
  background: #FFF8F0;
  overflow: hidden;
}
.product-card__img {
  position: absolute;
  inset: 0;
  width: 100%; height: 100%;
  object-fit: cover;
  transition: transform .35s ease;
}
.product-card:hover .product-card__img { transform: scale(1.05); }

.product-card__badge {
  position: absolute;
  top: 7px; left: 7px;
  font-size: 9px; font-weight: 700;
  padding: 2px 7px;
  border-radius: 20px;
  text-transform: uppercase; letter-spacing: .4px;
}
.badge--hot_sale { background:#ff4d4f; color:#fff; }
.badge--new      { background:#52c41a; color:#fff; }
.badge--best     { background:#E8742A; color:#fff; }

.product-card__disc {
  position: absolute;
  top: 7px; right: 35px;
  background: #FFF0E6;
  color: #E8742A;
  font-size: 9px; font-weight: 700;
  padding: 2px 6px;
  border-radius: 20px;
}
.product-card__wish {
  position: absolute;
  top: 5px; right: 6px;
  width: 28px; height: 28px;
  background: rgba(255,255,255,.92);
  border: none;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer;
  box-shadow: 0 1px 6px rgba(0,0,0,.10);
  transition: transform .2s;
}
.product-card__wish:hover { transform: scale(1.18); }
.product-card__wish.active svg { fill: #E8742A; }

.product-card__body { padding: 10px 12px 6px; flex: 1; }
.product-card__name {
  font-size: 12px; font-weight: 600; color: #1A1108;
  line-height: 1.35; margin-bottom: 4px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.product-card__rating {
  display: flex; align-items: center; gap: 3px;
  margin-bottom: 4px;
}
.pc-star  { color: #F5A623; font-size: 11px; }
.pc-rval  { font-size: 11px; font-weight: 600; color: #555; }
.pc-sold  { font-size: 10px; color: #C4B4A8; margin-left: 3px; }
.product-card__prices { display: flex; align-items: center; gap: 5px; flex-wrap: wrap; }
.pc-price { font-size: 13px; font-weight: 700; color: #E8742A; }
.pc-price.sm { font-size: 11px; }
.pc-orig  { font-size: 10px; color: #C4B4A8; text-decoration: line-through; }
.pc-orig.sm { font-size: 9px; }

.product-card__add {
  margin: 0 12px 12px;
  background: #E8742A;
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 8px;
  font-size: 15px; font-weight: 700;
  font-family: 'Poppins', sans-serif;
  cursor: pointer;
  transition: background .2s, transform .15s;
  width: calc(100% - 24px);
}
.product-card__add:hover  { background: #C45E18; }
.product-card__add:active { transform: scale(.96); }
.product-card__add:disabled { background: #E0D8D0; color: #AAA; cursor: not-allowed; }

/* ─── Mini card ─────────────────────────────────────── */
.product-mini {
  flex-shrink: 0;
  width: 138px;
  background: #fff;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0,0,0,.06);
  text-decoration: none;
  color: inherit;
  border: 1.5px solid #F5EAE0;
  transition: transform .25s, box-shadow .25s;
  display: flex;
  flex-direction: column;
}
.product-mini:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(232,116,42,.13); }
.product-mini__img {
  height: 108px;
  background: #FFF8F0;
  position: relative;
  overflow: hidden;
}
.product-mini__img img {
  width: 100%; height: 100%;
  object-fit: cover;
  transition: transform .35s;
}
.product-mini:hover .product-mini__img img { transform: scale(1.05); }
.pmi-ph {
  width: 100%; height: 100%;
  display: flex; align-items: center; justify-content: center;
  font-size: 30px;
}
.product-mini__badge {
  position: absolute;
  top: 6px; left: 6px;
  background: #ff4d4f; color: #fff;
  font-size: 8px; font-weight: 700;
  padding: 2px 6px;
  border-radius: 20px;
  text-transform: uppercase;
}
.product-mini__info { padding: 8px 10px 10px; }
.product-mini__name {
  font-size: 11px; font-weight: 600; color: #1A1108;
  line-height: 1.35; margin-bottom: 4px;
  display: -webkit-box;
  -webkit-line-clamp: 2; -webkit-box-orient: vertical;
  overflow: hidden;
}
.product-mini__price-row { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; margin-bottom: 3px; }
.product-mini__rating { font-size: 10px; color: #9B8B7E; }

/* Grid helper */
.products-grid {
  display: grid;
  grid-template-columns: repeat(2,1fr);
  gap: 12px;
}
</style>

<script>
function pcToggleWishlist(id, btn) {
  btn.classList.toggle('active');
  var svg = btn.querySelector('svg');
  svg.setAttribute('fill', btn.classList.contains('active') ? '#E8742A' : 'none');
  if (typeof PawAPI !== 'undefined') PawAPI.Product.toggleWishlist(id).catch(function(){});
}

function pcAddToCart(id, btn) {
  var orig = btn.textContent;
  btn.textContent = '✓';
  btn.style.background = '#22c55e';
  setTimeout(function(){ btn.textContent = orig; btn.style.background = ''; }, 1000);

  // update cart badge
  var badge = document.querySelector('.nav-icon--cart .nav-badge');
  if (badge) {
    var n = parseInt(badge.textContent.replace('+','')) || 0;
    badge.textContent = (n+1) > 9 ? '9+' : (n+1);
  } else {
    var wrap = document.querySelector('.nav-icon--cart');
    if (wrap) {
      badge = document.createElement('span');
      badge.className = 'nav-badge';
      badge.textContent = '1';
      wrap.prepend(badge);
    }
  }

  if (typeof PawAPI !== 'undefined') {
    PawAPI.Product.addToCart(id, 1).catch(function(){});
  }
}

// global alias
window.addToCart    = pcAddToCart;
window.toggleWishlist = pcToggleWishlist;
</script>
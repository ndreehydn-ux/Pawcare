<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
$activePage = 'home';
if (!$user) {
    logoutCustomer();
    header('Location: ' . APP_URL . '/auth/login.php');
    exit;
}

// ── Data from PHP Arrays (no DB) ──────────────────────────
global $DUMMY_PRODUCTS, $DUMMY_REVIEWS, $DUMMY_FAQ;

// Featured products: top 6 by sold
$featuredProds = $DUMMY_PRODUCTS ?? [];
usort($featuredProds, fn($a,$b) => ($b['sold']??0) <=> ($a['sold']??0));
$featuredProds = array_slice($featuredProds, 0, 6);

// Reviews
$reviews = $DUMMY_REVIEWS ?? [];

// FAQ (first 4)
$faqs = array_slice($DUMMY_FAQ ?? [], 0, 4);

$cartCount = getCartCount();

$hour = (int)date('H');
$greeting = $hour < 12 ? 'Morning' : ($hour < 17 ? 'Afternoon' : 'Evening');

// Avatar URL helper
function avatarUrl(array $user): string {
    return 'https://ui-avatars.com/api/?name=' . urlencode($user['name'])
         . '&background=E8742A&color=fff&size=80&bold=true';
}

// Product image fallback
function featuredImg(array $prod): string {
    $fallbacks = [
        'food'        => 'https://images.unsplash.com/photo-1601758174114-e711c0cbaa69?w=400&q=80',
        'snack'       => 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=400&q=80',
        'toy'         => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=400&q=80',
        'accessories' => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=400&q=80',
    ];
    return $fallbacks[$prod['category'] ?? 'food']
        ?? 'https://placehold.co/300x200/F5F0EB/E8742A?text=PawCare';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
  <title>Home — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/home.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animation.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-wrapper">

  <?= renderFlash() ?>

  <!-- ══════════════════════════════════════
       TOP BAR
  ══════════════════════════════════════ -->
  <header class="home-topbar">
    <div class="home-topbar-left">
      <span class="home-greeting">Good <?= $greeting ?> 👋</span>
      <h2 class="home-username"><?= htmlspecialchars($user['name']) ?></h2>
    </div>
    <div class="home-topbar-right">
      <a href="<?= APP_URL ?>/shop/cart.php" class="topbar-icon-btn" title="Cart">
        🛒
        <?php if ($cartCount > 0): ?>
          <span class="cart-badge"><?= min(99, (int)$cartCount) ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/customer/profile.php" class="topbar-avatar" title="Profile">
        <img src="<?= avatarUrl($user) ?>" alt="<?= htmlspecialchars($user['name']) ?>">
      </a>
    </div>
  </header>

  <!-- ══════════════════════════════════════
       HERO BANNER
  ══════════════════════════════════════ -->
  <a href="<?= APP_URL ?>/services/grooming.php" class="hero-banner">
    <img
      src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=900&q=85"
      alt="Full Grooming – PawCare"
      loading="eager"
    >
    <div class="hero-banner-overlay">
      <span class="hero-banner-tag">✨ Popular Choice</span>
      <h3 class="hero-banner-title">Full Grooming</h3>
      <div class="hero-banner-meta">
        <span>⏱ 120 – 180 min</span>
        <span>💰 From Rp99.000</span>
      </div>
    </div>
  </a>

  <!-- ══════════════════════════════════════
       OUR SERVICES
  ══════════════════════════════════════ -->
  <section class="home-section">
    <div class="section-header">
      <h3 class="section-title">Our Services</h3>
    </div>
    <div class="service-grid">
      <a href="<?= APP_URL ?>/services/grooming.php" class="service-card animate-fade-in-up">
        <div class="service-icon" style="background:rgba(232,116,42,.12)">✂️</div>
        <h3>Grooming</h3>
        <span>Professional styling</span>
      </a>
      <a href="<?= APP_URL ?>/services/hotel.php" class="service-card animate-fade-in-up delay-100">
        <div class="service-icon" style="background:rgba(59,130,246,.10)">🏨</div>
        <h3>Pet Hotel</h3>
        <span>Luxury boarding</span>
      </a>
      <a href="<?= APP_URL ?>/services/walking.php" class="service-card animate-fade-in-up delay-200">
        <div class="service-icon" style="background:rgba(34,197,94,.10)">🦮</div>
        <h3>Pet Walking</h3>
        <span>Safe daily walks</span>
      </a>
      <a href="<?= APP_URL ?>/services/taxi.php" class="service-card animate-fade-in-up delay-300">
        <div class="service-icon" style="background:rgba(139,92,246,.10)">🚗</div>
        <h3>Pet Taxi</h3>
        <span>Safe transport</span>
      </a>
    </div>
  </section>

  <!-- ══════════════════════════════════════
       PROMO BANNER
  ══════════════════════════════════════ -->
  <a href="<?= APP_URL ?>/services/grooming.php" class="promo-banner animate-fade-in-up">
    <div class="promo-banner-content">
      <div class="promo-tag">🎉 Special Offer</div>
      <h3>Diskon 20%<br>Pesanan Pertama!</h3>
      <p>Gunakan kode <strong>PAWCARE20</strong></p>
      <span class="promo-cta">Book Now →</span>
    </div>
    <div class="promo-banner-dog">🐶</div>
  </a>

  <!-- ══════════════════════════════════════
       RECOMMENDED PRODUCTS
  ══════════════════════════════════════ -->
  <section class="home-section">
    <div class="section-header">
      <h3 class="section-title">Recommended for you</h3>
      <a href="<?= APP_URL ?>/customer/shop.php" class="section-link">See All →</a>
    </div>
    <?php if (empty($featuredProds)): ?>
      <p class="empty-state-text">Produk belum tersedia.</p>
    <?php else: ?>
    <div class="featured-products">
      <?php foreach ($featuredProds as $prod): ?>
      <a href="<?= APP_URL ?>/customer/shop.php?product=<?= (int)$prod['id'] ?>" class="product-card-mini">
        <div class="product-card-mini-img">
          <img
            src="<?= featuredImg($prod) ?>"
            alt="<?= htmlspecialchars($prod['name']) ?>"
            loading="lazy"
          >
          <?php if (!empty($prod['badge'])): ?>
            <span class="product-badge"><?= htmlspecialchars($prod['badge']) ?></span>
          <?php endif; ?>
        </div>
        <div class="product-card-mini-info">
          <p class="product-name-mini"><?= htmlspecialchars($prod['name']) ?></p>
          <div class="product-price-row">
            <span class="product-price"><?= formatRupiah((int)$prod['price']) ?></span>
            <?php if (!empty($prod['old_price'])): ?>
              <span class="product-old-price"><?= formatRupiah((int)$prod['old_price']) ?></span>
            <?php endif; ?>
          </div>
          <div class="product-rating-mini">⭐ <?= number_format((float)($prod['rating'] ?? 4.5), 1) ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ══════════════════════════════════════
       CUSTOMER REVIEWS
  ══════════════════════════════════════ -->
  <section class="home-section">
    <div class="section-header">
      <h3 class="section-title">What They Say 💬</h3>
    </div>
    <?php if (empty($reviews)): ?>
      <p class="empty-state-text">Belum ada ulasan.</p>
    <?php else: ?>
    <div class="reviews-scroll">
      <?php
      $serviceLabels = [
          'grooming' => '✂️ Grooming',
          'walking'  => '🦮 Walking',
          'hotel'    => '🏨 Hotel',
          'taxi'     => '🚗 Taxi',
      ];
      foreach ($reviews as $r):
          $avatarU = 'https://ui-avatars.com/api/?name=' . urlencode($r['customer'] ?? 'U')
                   . '&background=E8742A&color=fff&size=80&bold=true';
          $serviceLabel = $serviceLabels[$r['service']] ?? ucfirst($r['service'] ?? '');
      ?>
      <div class="review-card animate-fade-in-up">
        <div class="review-card-header">
          <img src="<?= $avatarU ?>" alt="<?= htmlspecialchars($r['customer'] ?? '') ?>">
          <div>
            <strong><?= htmlspecialchars($r['customer'] ?? 'Customer') ?></strong>
            <span><?= htmlspecialchars($r['pet'] ?? '') ?></span>
          </div>
          <span class="review-service-badge"><?= $serviceLabel ?></span>
        </div>
        <div class="review-stars">
          <?= str_repeat('⭐', min(5, max(1, (int)($r['rating'] ?? 5)))) ?>
        </div>
        <p class="review-text">"<?= htmlspecialchars($r['comment']) ?>"</p>
        <span class="review-date">
          <?= !empty($r['date']) ? date('d M Y', strtotime($r['date'])) : '' ?>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ══════════════════════════════════════
       FAQ PREVIEW
  ══════════════════════════════════════ -->
  <section class="home-section">
    <div class="section-header">
      <h3 class="section-title">FAQ</h3>
      <a href="<?= APP_URL ?>/profile/faq.php" class="section-link">See All →</a>
    </div>
    <?php if (empty($faqs)): ?>
      <p class="empty-state-text">FAQ belum tersedia.</p>
    <?php else: ?>
    <div class="faq-preview-list">
      <?php foreach ($faqs as $f): ?>
      <a href="<?= APP_URL ?>/profile/faq.php" class="faq-preview-item">
        <span>❓ <?= htmlspecialchars($f['q']) ?></span>
        <span class="faq-arrow">›</span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ══════════════════════════════════════
       FOOTER
  ══════════════════════════════════════ -->
  <footer class="site-footer">
    <div class="footer-logo">🐾 PawCare</div>
    <p>All-in-one dog care platform.<br>Trusted by 1,400+ pet owners across Indonesia.</p>
    <div class="footer-social">
      <a href="#" title="Instagram">📸</a>
      <a href="#" title="TikTok">🎵</a>
      <a href="#" title="Twitter">🐦</a>
      <a href="#" title="YouTube">▶️</a>
    </div>
    <p class="footer-copy">© <?= date('Y') ?> PawCare. All rights reserved.</p>
  </footer>

  <!-- ══════════════════════════════════════
       BOTTOM NAV
  ══════════════════════════════════════ -->
<?php $activePage = 'home'; require_once __DIR__.'/../components/navbar.php'; ?>

</div><!-- /.app-wrapper -->

<script>
/* Scroll-triggered fade-up animation */
(function() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity = '1';
        e.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

  document.querySelectorAll('.animate-fade-in-up').forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = `opacity 0.5s ease ${i * 0.05}s, transform 0.5s ease ${i * 0.05}s`;
    observer.observe(el);
  });
})();
</script>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
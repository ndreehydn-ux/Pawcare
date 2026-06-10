<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();
$activePage = 'profile';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Privacy Policy — PawCare</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/profile.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-wrapper">

<header class="page-header">
  <a href="<?= APP_URL ?>/customer/profile.php" class="back-btn">←</a>
  <h2>Data &amp; Privacy Policy</h2>
  <div style="width:36px"></div>
</header>

<!-- Hero -->
<div style="background:#fff;padding:28px 20px;text-align:center;border-bottom:8px solid #F9F5F0">
  <div style="display:flex;align-items:center;justify-content:center;gap:-8px;margin-bottom:12px">
    <div style="width:56px;height:56px;border-radius:50%;overflow:hidden;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.12)">
      <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=100&q=80" style="width:100%;height:100%;object-fit:cover" alt="Dog">
    </div>
    <div style="width:42px;height:42px;background:#E8742A;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;margin-left:-12px;border:2px solid #fff;box-shadow:0 2px 8px rgba(232,116,42,.3)">🔒</div>
  </div>
  <h3 style="font-size:18px;font-weight:800;color:#1A1108;margin-bottom:6px">Kebijakan Privasi</h3>
  <p style="font-size:12px;color:#9B8B7E;line-height:1.7;max-width:280px;margin:0 auto">PawCare menghargai privasi Anda dan berkomitmen untuk melindungi data pribadi yang Anda berikan.</p>
</div>

<!-- Content -->
<div style="padding:16px;display:flex;flex-direction:column;gap:12px;padding-bottom:90px">

  <?php
  $sections = [
    ['1. Data yang Kami Kumpulkan', [
      ['👤','Nama, nomor telepon, email'],
      ['📍','Alamat, lokasi penjemputan &amp; tujuan'],
      ['🐾','Data hewan peliharaan'],
      ['📋','Riwayat pemesanan &amp; transaksi'],
      ['💳','Metode pembayaran'],
    ], null],
    ['2. Tujuan Penggunaan Data', null,
      'Data digunakan untuk memproses pesanan, pelacakan layanan, pembayaran, rekomendasi layanan, dan peningkatan pengalaman pengguna.'],
    ['3. Penggunaan Lokasi', null,
      'Data lokasi hanya digunakan saat Anda memesan layanan berbasis lokasi seperti Pet Taxi atau Pet Walking.'],
    ['4. Keamanan Data', null,
      'PawCare menggunakan enkripsi SSL 256-bit untuk melindungi data Anda saat transmisi. Data disimpan di server yang aman dan hanya dapat diakses oleh pihak yang berwenang.'],
    ['5. Pembagian Data dengan Pihak Ketiga', null,
      'Kami tidak pernah menjual atau menyewakan data pribadi Anda kepada pihak ketiga. Data hanya dibagikan kepada mitra layanan (groomer, walker, driver) yang telah menandatangani perjanjian kerahasiaan.'],
    ['6. Hak Pengguna', [
      ['✏️','Hak mengakses &amp; mengoreksi data'],
      ['🗑️','Hak menghapus akun &amp; data'],
      ['📤','Hak portabilitas data'],
      ['🚫','Hak menolak pemrosesan data tertentu'],
    ], null],
    ['7. Cookie &amp; Pelacakan', null,
      'Kami menggunakan cookie untuk meningkatkan pengalaman pengguna dan menganalisis penggunaan layanan. Anda dapat menonaktifkan cookie melalui pengaturan browser Anda.'],
    ['8. Perubahan Kebijakan', null,
      'Kebijakan privasi ini dapat diperbarui sewaktu-waktu. Kami akan memberitahu Anda melalui email atau notifikasi in-app jika ada perubahan material.'],
    ['9. Kontak', null,
      'Pertanyaan terkait privasi dapat dikirimkan ke: privacy@pawcare.id atau WhatsApp 0800-PAWCARE (08.00–22.00 WIB).'],
  ];
  foreach ($sections as [$title, $list, $text]): ?>
  <div style="background:#fff;border-radius:16px;padding:18px;box-shadow:0 2px 10px rgba(0,0,0,.05);border:1.5px solid #F5EAE0">
    <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:12px;display:flex;align-items:center;gap:8px">
      <div style="width:4px;height:16px;background:#E8742A;border-radius:2px;flex-shrink:0"></div>
      <?= $title ?>
    </div>
    <?php if ($list): ?>
      <div style="display:flex;flex-direction:column;gap:10px">
        <?php foreach ($list as [$ico, $item]): ?>
        <div style="display:flex;align-items:flex-start;gap:10px">
          <span style="font-size:16px;flex-shrink:0;margin-top:1px"><?= $ico ?></span>
          <span style="font-size:13px;color:#6B5B4E;line-height:1.5"><?= $item ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($text): ?>
      <p style="font-size:13px;color:#6B5B4E;line-height:1.7"><?= $text ?></p>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <p style="font-size:11px;color:#9B8B7E;text-align:center;padding:8px 0">Terakhir diperbarui: 1 Januari 2025 · PawCare v<?= APP_VERSION ?></p>
</div>

<?php require_once __DIR__ . '/../components/navbar.php'; ?>
</div>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
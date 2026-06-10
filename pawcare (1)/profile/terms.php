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
  <title>Syarat &amp; Ketentuan — PawCare</title>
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
  <h2>Syarat &amp; Ketentuan</h2>
  <div style="width:36px"></div>
</header>

<div style="background:#fff;padding:24px 20px;text-align:center;border-bottom:8px solid #F9F5F0">
  <div style="font-size:48px;margin-bottom:10px">📜</div>
  <h3 style="font-size:17px;font-weight:800;color:#1A1108;margin-bottom:6px">Syarat &amp; Ketentuan PawCare</h3>
  <p style="font-size:12px;color:#9B8B7E;line-height:1.6">Dengan menggunakan layanan PawCare, Anda menyetujui syarat dan ketentuan berikut.</p>
</div>

<div style="padding:16px;display:flex;flex-direction:column;gap:12px;padding-bottom:90px">

<?php
$terms = [
  ['1. Penerimaan Syarat', null,
    'Dengan mendaftar dan menggunakan layanan PawCare, Anda menyatakan telah membaca, memahami, dan menyetujui seluruh syarat dan ketentuan yang berlaku. Jika Anda tidak setuju, mohon untuk tidak menggunakan layanan kami.'],
  ['2. Pemesanan Layanan', [
    ['✅','Pemesanan dianggap sah setelah konfirmasi dan pembayaran diterima.'],
    ['📅','Jadwal layanan ditentukan berdasarkan ketersediaan groomer/walker/staf.'],
    ['🔔','Konfirmasi booking akan dikirimkan melalui notifikasi aplikasi.'],
    ['⏰','Pemesanan dapat dilakukan minimal 1 jam sebelum jadwal layanan.'],
  ], null],
  ['3. Pembatalan &amp; Refund', [
    ['✅','Pembatalan >2 jam sebelum jadwal: Refund penuh (100%).'],
    ['⚠️','Pembatalan <2 jam sebelum jadwal: Biaya pembatalan 50%.'],
    ['❌','No-show (tidak hadir tanpa pemberitahuan): Tidak ada refund.'],
    ['💳','Refund diproses 1-3 hari kerja ke metode pembayaran asal.'],
  ], null],
  ['4. Keselamatan Hewan Peliharaan', [
    ['🐾','Customer wajib memberikan informasi akurat tentang kondisi kesehatan hewan.'],
    ['💉','Hewan yang sakit atau dalam kondisi tidak stabil tidak dapat menggunakan layanan.'],
    ['📋','PawCare tidak bertanggung jawab atas kondisi kesehatan yang sudah ada sebelumnya.'],
    ['🚨','Dalam keadaan darurat medis, kami akan menghubungi customer dan membawa hewan ke klinik terdekat.'],
  ], null],
  ['5. Tanggung Jawab Customer', [
    ['✔️','Memberikan informasi yang akurat saat pemesanan.'],
    ['✔️','Memastikan hewan peliharaan telah divaksinasi.'],
    ['✔️','Hewan harus dalam kondisi sehat dan tidak agresif.'],
    ['✔️','Menginformasikan perilaku khusus atau kondisi medis hewan.'],
  ], null],
  ['6. Pembayaran', [
    ['💳','Pembayaran dilakukan melalui metode yang tersedia: QRIS, GoPay, Dana, OVO, VA BCA, VA Mandiri.'],
    ['🔒','Semua transaksi dienkripsi dan aman.'],
    ['🧾','Bukti pembayaran dapat diunduh dari halaman booking.'],
  ], null],
  ['7. Pet Taxi', null,
    'Layanan Pet Taxi tersedia 06.00-22.00 WIB. Driver wajib memastikan keamanan hewan selama perjalanan. Customer bertanggung jawab atas kandang/carrier yang sesuai untuk hewan berukuran besar.'],
  ['8. Pet Hotel', null,
    'Hewan yang menginap wajib memiliki vaksinasi lengkap (dibuktikan dengan buku vaksin). PawCare berhak menolak hewan yang tidak memenuhi syarat kesehatan. Live camera tersedia selama 24 jam.'],
  ['9. Modifikasi Layanan', null,
    'PawCare berhak mengubah, menambah, atau menghentikan layanan kapan saja dengan pemberitahuan terlebih dahulu melalui aplikasi atau email.'],
  ['10. Hukum yang Berlaku', null,
    'Syarat dan ketentuan ini tunduk pada hukum Republik Indonesia. Segala sengketa akan diselesaikan melalui mediasi atau pengadilan yang berwenang di Jakarta.'],
];
foreach ($terms as [$title, $list, $text]): ?>
<div style="background:#fff;border-radius:16px;padding:18px;box-shadow:0 2px 10px rgba(0,0,0,.05);border:1.5px solid #F5EAE0">
  <div style="font-size:14px;font-weight:700;color:#1A1108;margin-bottom:12px;display:flex;align-items:center;gap:8px">
    <div style="width:4px;height:16px;background:#E8742A;border-radius:2px;flex-shrink:0"></div>
    <?= $title ?>
  </div>
  <?php if ($list): ?>
    <div style="display:flex;flex-direction:column;gap:9px">
      <?php foreach ($list as [$ico,$item]): ?>
      <div style="display:flex;align-items:flex-start;gap:10px">
        <span style="font-size:15px;flex-shrink:0;margin-top:1px"><?= $ico ?></span>
        <span style="font-size:13px;color:#6B5B4E;line-height:1.5"><?= $item ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($text): ?><p style="font-size:13px;color:#6B5B4E;line-height:1.7"><?= $text ?></p><?php endif; ?>
</div>
<?php endforeach; ?>

<p style="font-size:11px;color:#9B8B7E;text-align:center;padding:8px 0">Terakhir diperbarui: 1 Januari 2025 · PawCare v<?= APP_VERSION ?></p>
</div>

<?php require_once __DIR__ . '/../components/navbar.php'; ?>
</div>
<script src="<?= APP_URL ?>/assets/js/navbar.js"></script>
</body>
</html>
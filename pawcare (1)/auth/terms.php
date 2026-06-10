<?php
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/config.php';

// Cek dari mana user datang (signup atau login)
$from = $_GET['from'] ?? 'signup'; // 'signup' | 'login'
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syarat & Ketentuan – PawCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
    <style>
        body {
            background: #F9F5F0;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── Top bar ── */
        .tnc-topbar {
            background: #fff;
            border-bottom: 1px solid #f0ece6;
            padding: 14px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            position: sticky;
            top: 0;
            z-index: 10;
            box-shadow: 0 1px 6px rgba(0,0,0,.06);
        }

        .tnc-back-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #E8742A;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            padding: 7px 14px;
            border-radius: 8px;
            border: 1.5px solid #E8742A;
            transition: background .18s, color .18s;
        }
        .tnc-back-btn:hover { background: #E8742A; color: #fff; }

        .tnc-topbar-logo {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: 4px;
        }
        .tnc-topbar-logo-icon {
            width: 34px; height: 34px;
            background: #E8742A;
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 17px;
        }
        .tnc-topbar-logo-text {
            font-size: 17px; font-weight: 800; color: #1a1a1a;
        }

        .tnc-topbar-title {
            margin-left: auto;
            font-size: 13px;
            color: #888;
            font-weight: 500;
        }

        /* ── Page layout ── */
        .tnc-page {
            max-width: 760px;
            margin: 36px auto;
            padding: 0 20px 120px; /* bottom padding for sticky footer */
            flex: 1;
        }

        .tnc-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(0,0,0,.07);
            overflow: hidden;
        }

        .tnc-card-header {
            background: linear-gradient(135deg, #E8742A 0%, #d4611a 100%);
            padding: 28px 32px;
            color: #fff;
        }

        .tnc-card-header h1 {
            font-size: 22px;
            font-weight: 800;
            margin: 0 0 6px;
        }

        .tnc-card-header p {
            font-size: 13px;
            margin: 0;
            opacity: .85;
        }

        .tnc-card-body {
            padding: 28px 32px;
            font-size: 14px;
            line-height: 1.8;
            color: #444;
        }

        .tnc-card-body h4 {
            font-size: 15px;
            font-weight: 700;
            color: #1a1a1a;
            margin: 28px 0 8px;
            padding-bottom: 6px;
            border-bottom: 2px solid #f0ece6;
        }
        .tnc-card-body h4:first-child { margin-top: 0; }

        .tnc-card-body p { margin: 0 0 12px; }

        .tnc-card-body ul {
            padding-left: 20px;
            margin: 6px 0 14px;
        }
        .tnc-card-body ul li { margin-bottom: 5px; }

        /* ── Sticky footer ── */
        .tnc-sticky-footer {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: #fff;
            border-top: 1px solid #f0ece6;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            box-shadow: 0 -4px 16px rgba(0,0,0,.08);
            z-index: 10;
        }

        .tnc-agree-btn {
            padding: 13px 36px;
            background: linear-gradient(135deg, #E8742A, #d4611a);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: opacity .2s, transform .15s;
            display: flex; align-items: center; gap: 8px;
        }
        .tnc-agree-btn:hover { opacity: .88; transform: translateY(-1px); }
        .tnc-agree-btn:disabled {
            background: #d1d5db;
            cursor: not-allowed;
            transform: none;
            opacity: 1;
        }

        .tnc-decline-btn {
            padding: 13px 24px;
            background: transparent;
            color: #888;
            border: 1.5px solid #e5e7eb;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background .2s;
            text-decoration: none;
        }
        .tnc-decline-btn:hover { background: #f9f5f0; color: #555; }

        .tnc-scroll-note {
            font-size: 12px;
            color: #f97316;
            font-weight: 600;
            text-align: center;
            transition: opacity .3s;
        }
        .tnc-scroll-note.hidden { opacity: 0; pointer-events: none; }

        @media (max-width: 600px) {
            .tnc-card-body, .tnc-card-header { padding: 20px 18px; }
            .tnc-page { margin: 16px auto; }
            .tnc-topbar-title { display: none; }
        }
    </style>
</head>
<body>

<!-- Top bar -->
<div class="tnc-topbar">
    <a href="<?= APP_URL ?>/auth/<?= $from === 'login' ? 'login' : 'signup' ?>.php" class="tnc-back-btn">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <polyline points="15 18 9 12 15 6"/>
        </svg>
        Kembali
    </a>
    <div class="tnc-topbar-logo">
        <div class="tnc-topbar-logo-icon">🐾</div>
        <span class="tnc-topbar-logo-text">PawCare</span>
    </div>
    <span class="tnc-topbar-title">Syarat &amp; Ketentuan Penggunaan</span>
</div>

<!-- Content -->
<div class="tnc-page">
    <div class="tnc-card">
        <div class="tnc-card-header">
            <h1>📋 Syarat &amp; Ketentuan</h1>
            <p>Terakhir diperbarui: 1 Januari 2025 &nbsp;·&nbsp; Baca seluruh isi sebelum menyetujui</p>
        </div>

        <div class="tnc-card-body" id="tncBody">

            <h4>1. Penerimaan Syarat &amp; Ketentuan</h4>
            <p>
                Dengan mengakses atau menggunakan layanan PawCare ("Layanan"), Anda menyatakan bahwa Anda telah membaca,
                memahami, dan menyetujui untuk terikat oleh Syarat &amp; Ketentuan ini ("S&amp;K") beserta Kebijakan Privasi
                kami. Jika Anda tidak menyetujui seluruh S&amp;K ini, Anda tidak diizinkan untuk menggunakan Layanan kami.
                S&amp;K ini berlaku bagi seluruh pengguna, pengunjung, dan pihak lain yang mengakses atau menggunakan Layanan.
            </p>

            <h4>2. Deskripsi Layanan</h4>
            <p>
                PawCare adalah platform layanan perawatan hewan peliharaan yang menyediakan berbagai layanan termasuk namun
                tidak terbatas pada grooming profesional, pet hotel, pet walking, pet taxi, dan penjualan produk hewan
                peliharaan. Layanan kami tersedia melalui situs web dan aplikasi mobile PawCare.
            </p>

            <h4>3. Persyaratan Akun</h4>
            <p>Untuk menggunakan fitur tertentu dalam Layanan kami, Anda perlu membuat akun. Dengan membuat akun, Anda menyetujui bahwa:</p>
            <ul>
                <li>Informasi yang Anda berikan adalah akurat, lengkap, dan terkini.</li>
                <li>Anda bertanggung jawab untuk menjaga kerahasiaan kata sandi akun Anda.</li>
                <li>Anda bertanggung jawab atas seluruh aktivitas yang terjadi di bawah akun Anda.</li>
                <li>Anda berusia minimal 17 tahun atau telah mendapatkan izin dari orang tua/wali.</li>
                <li>Anda akan segera memberitahu kami jika terdapat akses tidak sah ke akun Anda.</li>
            </ul>
            <p>PawCare berhak menangguhkan atau menghapus akun yang melanggar S&amp;K ini tanpa pemberitahuan sebelumnya.</p>

            <h4>4. Pemesanan dan Pembayaran</h4>
            <p>
                Semua pemesanan layanan dilakukan melalui platform PawCare. Harga yang tercantum sudah termasuk PPN
                (Pajak Pertambahan Nilai) sesuai peraturan yang berlaku di Indonesia. Pembayaran dapat dilakukan melalui
                berbagai metode yang tersedia di platform kami, termasuk transfer bank, dompet digital, dan kartu kredit/debit.
            </p>
            <p>
                Konfirmasi pemesanan akan dikirimkan melalui email setelah pembayaran berhasil diproses. PawCare berhak
                membatalkan pemesanan jika terjadi kesalahan teknis, ketidaktersediaan layanan, atau pelanggaran S&amp;K ini.
            </p>

            <h4>5. Kebijakan Pembatalan dan Pengembalian Dana</h4>
            <p>
                Pembatalan yang dilakukan lebih dari 24 jam sebelum jadwal layanan akan mendapatkan pengembalian dana penuh.
                Pembatalan dalam kurun waktu 12–24 jam sebelum jadwal dikenakan biaya pembatalan sebesar 50% dari total biaya layanan.
                Pembatalan kurang dari 12 jam sebelum jadwal tidak mendapatkan pengembalian dana.
                Pengembalian dana akan diproses dalam 3–7 hari kerja ke metode pembayaran asal.
            </p>

            <h4>6. Tanggung Jawab Pengguna</h4>
            <p>Sebagai pengguna layanan PawCare, Anda bertanggung jawab untuk:</p>
            <ul>
                <li>Memberikan informasi lengkap dan akurat mengenai kondisi kesehatan hewan peliharaan Anda.</li>
                <li>Memastikan hewan peliharaan Anda telah divaksinasi sesuai ketentuan yang berlaku.</li>
                <li>Memberitahu staff PawCare mengenai perilaku atau kondisi khusus hewan peliharaan Anda.</li>
                <li>Tidak menggunakan Layanan untuk tujuan yang melanggar hukum atau merugikan pihak lain.</li>
                <li>Menghormati staff dan pengguna lain dari platform PawCare.</li>
            </ul>

            <h4>7. Kesehatan dan Keselamatan Hewan</h4>
            <p>
                PawCare berkomitmen untuk menjaga kesehatan dan keselamatan setiap hewan peliharaan yang dipercayakan
                kepada kami. Namun, dalam kondisi tertentu yang berada di luar kendali kami (force majeure, kondisi
                kesehatan hewan yang tidak diungkapkan sebelumnya, dll.), PawCare tidak dapat bertanggung jawab atas
                kejadian yang tidak terduga.
            </p>
            <p>
                Pengguna wajib memberikan informasi kesehatan yang lengkap dan jujur. Hewan yang terdiagnosis penyakit
                menular tidak dapat menggunakan layanan grooming atau hotel bersama hewan lain.
            </p>

            <h4>8. Privasi dan Perlindungan Data</h4>
            <p>
                Pengumpulan, penggunaan, dan penyimpanan data pribadi Anda diatur dalam Kebijakan Privasi PawCare yang
                merupakan bagian tak terpisahkan dari S&amp;K ini. Dengan menggunakan Layanan kami, Anda menyetujui
                pemrosesan data Anda sesuai dengan Kebijakan Privasi tersebut. Kami berkomitmen untuk melindungi data
                pribadi Anda sesuai dengan Undang-Undang Nomor 27 Tahun 2022 tentang Perlindungan Data Pribadi.
            </p>

            <h4>9. Hak Kekayaan Intelektual</h4>
            <p>
                Seluruh konten, desain, logo, merek dagang, dan materi lainnya yang tersedia di platform PawCare adalah
                milik PawCare atau pemberi lisensinya dan dilindungi oleh hukum kekayaan intelektual yang berlaku.
                Pengguna tidak diizinkan untuk menyalin, memodifikasi, mendistribusikan, atau menggunakan konten tersebut
                tanpa izin tertulis dari PawCare.
            </p>

            <h4>10. Batasan Tanggung Jawab</h4>
            <p>
                Sejauh diizinkan oleh hukum yang berlaku, PawCare tidak bertanggung jawab atas kerugian tidak langsung,
                insidental, khusus, konsekuensial, atau hukuman, termasuk namun tidak terbatas pada kehilangan keuntungan,
                data, penggunaan, niat baik, atau kerugian tidak berwujud lainnya, yang diakibatkan oleh penggunaan atau
                ketidakmampuan Anda menggunakan Layanan.
            </p>

            <h4>11. Perubahan Syarat &amp; Ketentuan</h4>
            <p>
                PawCare berhak untuk mengubah S&amp;K ini sewaktu-waktu. Perubahan material akan diberitahukan kepada
                pengguna melalui email yang terdaftar atau notifikasi di platform setidaknya 7 hari sebelum perubahan
                berlaku. Penggunaan berkelanjutan atas Layanan setelah perubahan tersebut berlaku dianggap sebagai
                persetujuan Anda atas S&amp;K yang telah diperbarui.
            </p>

            <h4>12. Penyelesaian Sengketa</h4>
            <p>
                S&amp;K ini diatur oleh dan ditafsirkan sesuai dengan hukum Republik Indonesia. Setiap perselisihan yang
                timbul dari atau sehubungan dengan S&amp;K ini akan diselesaikan melalui musyawarah mufakat. Apabila
                penyelesaian secara musyawarah tidak tercapai, para pihak sepakat untuk menyelesaikan sengketa melalui
                Badan Arbitrase Nasional Indonesia (BANI) atau pengadilan yang berwenang di Jakarta, Indonesia.
            </p>

            <h4>13. Hubungi Kami</h4>
            <p>Jika Anda memiliki pertanyaan mengenai S&amp;K ini, silakan hubungi kami melalui:</p>
            <ul>
                <li>Email: support@pawcare.id</li>
                <li>Telepon: +62 21 1234 5678</li>
                <li>Alamat: Jl. Hewan Sehat No. 10, Jakarta Selatan, DKI Jakarta 12345</li>
            </ul>
            <p>
                Dengan mengklik tombol <strong>"Saya Setuju"</strong> di bawah ini, Anda menyatakan telah membaca,
                memahami, dan menyetujui seluruh isi Syarat &amp; Ketentuan PawCare.
            </p>

        </div><!-- /tnc-card-body -->
    </div><!-- /tnc-card -->
</div>

<!-- Sticky footer -->
<div class="tnc-sticky-footer">
    <span class="tnc-scroll-note" id="scrollNote">⬇ Gulir ke bawah untuk membaca semua ketentuan</span>
    <button type="button" class="tnc-agree-btn" id="agreeBtn" disabled
            onclick="doAgree()">
        ✅ Saya Setuju
    </button>
    <a href="<?= APP_URL ?>/auth/<?= $from === 'login' ? 'login' : 'signup' ?>.php"
       class="tnc-decline-btn">Tidak Setuju</a>
</div>

<script>
(function () {
    var from   = <?= json_encode($from) ?>;
    var agreed = false;
    var btn    = document.getElementById('agreeBtn');
    var note   = document.getElementById('scrollNote');

    // Detect scroll near bottom (within 60px)
    window.addEventListener('scroll', function () {
        if (agreed) return;
        var scrolled = window.scrollY + window.innerHeight;
        var total    = document.documentElement.scrollHeight;
        if (scrolled >= total - 60) {
            btn.disabled = false;
            note.classList.add('hidden');
        }
    });

    // If page is short enough that no scroll needed
    window.dispatchEvent(new Event('scroll'));

    window.doAgree = function () {
        agreed = true;
        // Set flag in sessionStorage so signup page tahu user sudah setuju
        sessionStorage.setItem('pawcare_tnc_agreed', '1');
        // Redirect kembali ke halaman asal
        if (from === 'login') {
            window.location.href = <?= json_encode(APP_URL . '/auth/login.php?tnc=agreed') ?>;
        } else {
            window.location.href = <?= json_encode(APP_URL . '/auth/signup.php?tnc=agreed') ?>;
        }
    };
})();
</script>
</body>
</html>

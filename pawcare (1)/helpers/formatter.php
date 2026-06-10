<?php
/**
 * PawCare - Formatter Helper
 * Semua fungsi formatting: currency, date, time, string, status, file, dsb.
 */

// ============================================================
// CURRENCY & NUMBER
// ============================================================

/**
 * Format angka ke Rupiah
 * formatRupiah(250000) → "Rp 250.000"
 */
function formatRupiah(int|float|null $amount, bool $withPrefix = true): string {
    $formatted = number_format((int)($amount ?? 0), 0, ',', '.');
    return $withPrefix ? 'Rp ' . $formatted : $formatted;
}

/**
 * Format angka ke Rupiah singkat
 * formatRupiahShort(1500000) → "Rp 1,5 Jt"
 */
function formatRupiahShort(int|float|null $amount): string {
    $amount = (int)($amount ?? 0);
    if ($amount >= 1_000_000_000) {
        return 'Rp ' . number_format($amount / 1_000_000_000, 1, ',', '.') . ' M';
    }
    if ($amount >= 1_000_000) {
        return 'Rp ' . number_format($amount / 1_000_000, 1, ',', '.') . ' Jt';
    }
    if ($amount >= 1_000) {
        return 'Rp ' . number_format($amount / 1_000, 1, ',', '.') . ' Rb';
    }
    return 'Rp ' . $amount;
}

/**
 * Format angka dengan pemisah ribuan
 * formatNumber(1500000) → "1.500.000"
 */
function formatNumber(int|float|null $number, int $decimals = 0): string {
    return number_format((float)($number ?? 0), $decimals, ',', '.');
}

/**
 * Format persen
 * formatPercent(45.678) → "45.68%"
 */
function formatPercent(float|null $value, int $decimals = 1): string {
    return number_format((float)($value ?? 0), $decimals, ',', '.') . '%';
}

/**
 * Hitung tax dan return breakdown
 * getTaxBreakdown(450000) → ['subtotal'=>450000,'service_fee'=>22500,'tax'=>49500,'total'=>522000]
 */
function getTaxBreakdown(int $subtotal, float $serviceFeeRate = 0.05, float $taxRate = 0.11): array {
    $serviceFee = (int)round($subtotal * $serviceFeeRate);
    $tax        = (int)round($subtotal * $taxRate);
    $total      = $subtotal + $serviceFee + $tax;
    return [
        'subtotal'    => $subtotal,
        'service_fee' => $serviceFee,
        'tax'         => $tax,
        'total'       => $total,
    ];
}

/**
 * Hitung harga diskon
 * calculateDiscount(100000, 20) → ['original'=>100000,'discount_amount'=>20000,'final'=>80000,'percent'=>20]
 */
function calculateDiscount(int $price, int $discountPercent): array {
    $discountAmount = (int)round($price * $discountPercent / 100);
    return [
        'original'        => $price,
        'discount_amount' => $discountAmount,
        'final'           => $price - $discountAmount,
        'percent'         => $discountPercent,
    ];
}

// ============================================================
// DATE & TIME
// ============================================================

/**
 * Format tanggal Indonesia
 * formatDate('2024-05-20') → "20 Mei 2024"
 */
function formatDate(string|null $date, string $format = 'd M Y'): string {
    if (!$date) return '-';
    $months = [
        1  => 'Jan', 2  => 'Feb', 3  => 'Mar', 4  => 'Apr',
        5  => 'Mei', 6  => 'Jun', 7  => 'Jul', 8  => 'Ags',
        9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    try {
        $dt = new DateTime($date);
        if ($format === 'd M Y') {
            return $dt->format('d') . ' ' . $months[(int)$dt->format('n')] . ' ' . $dt->format('Y');
        }
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Format tanggal panjang Indonesia
 * formatDateLong('2024-05-20') → "Senin, 20 Mei 2024"
 */
function formatDateLong(string|null $date): string {
    if (!$date) return '-';
    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $months = [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
        5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
        9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
    ];
    try {
        $dt = new DateTime($date);
        return $days[(int)$dt->format('w')] . ', ' .
               $dt->format('d') . ' ' .
               $months[(int)$dt->format('n')] . ' ' .
               $dt->format('Y');
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Format waktu 12-jam dengan AM/PM
 * formatTime('14:30') → "2:30 PM"
 */
function formatTime(string|null $time, bool $use12h = true): string {
    if (!$time) return '-';
    try {
        $dt = new DateTime('1970-01-01 ' . $time);
        return $dt->format($use12h ? 'g:i A' : 'H:i');
    } catch (Exception $e) {
        return $time;
    }
}

/**
 * Format DateTime lengkap
 * formatDateTime('2024-05-20 14:30:00') → "20 Mei 2024, 14:30"
 */
function formatDateTime(string|null $datetime): string {
    if (!$datetime) return '-';
    try {
        $dt = new DateTime($datetime);
        return formatDate($dt->format('Y-m-d')) . ', ' . $dt->format('H:i');
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Relative time (time ago)
 * timeAgo('2024-05-19 10:00:00') → "1 hari yang lalu"
 */
function timeAgo(string|null $datetime): string {
    if (!$datetime) return '-';
    try {
        $now  = new DateTime();
        $past = new DateTime($datetime);
        $diff = $now->getTimestamp() - $past->getTimestamp();

        if ($diff < 60)     return 'Baru saja';
        if ($diff < 3600)   return (int)($diff / 60) . ' menit yang lalu';
        if ($diff < 86400)  return (int)($diff / 3600) . ' jam yang lalu';
        if ($diff < 604800) return (int)($diff / 86400) . ' hari yang lalu';
        if ($diff < 2592000) return (int)($diff / 604800) . ' minggu yang lalu';
        if ($diff < 31536000) return (int)($diff / 2592000) . ' bulan yang lalu';
        return (int)($diff / 31536000) . ' tahun yang lalu';
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Hitung durasi antara dua tanggal dalam malam
 * countNights('2024-05-20', '2024-05-23') → 3
 */
function countNights(string $checkIn, string $checkOut): int {
    try {
        $in  = new DateTime($checkIn);
        $out = new DateTime($checkOut);
        return max(0, (int)$in->diff($out)->days);
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Cek apakah tanggal sudah lewat
 */
function isPastDate(string $date): bool {
    try {
        $dt  = new DateTime($date);
        $now = new DateTime();
        return $dt < $now;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Format durasi menit ke jam/menit
 * formatDuration(90) → "1 Jam 30 Mnt"
 */
function formatDuration(int $minutes): string {
    if ($minutes < 60) return $minutes . ' Mnt';
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $m > 0 ? "{$h} Jam {$m} Mnt" : "{$h} Jam";
}

/**
 * Ambil nama hari dari tanggal
 * getDayName('2024-05-20') → "Senin"
 */
function getDayName(string $date): string {
    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    try {
        $dt = new DateTime($date);
        return $days[(int)$dt->format('w')];
    } catch (Exception $e) {
        return '-';
    }
}

// ============================================================
// STRING & TEXT
// ============================================================

/**
 * Truncate string dengan ellipsis
 * truncate('Ini adalah judul yang sangat panjang', 20) → "Ini adalah judul..."
 */
function truncate(string|null $text, int $limit = 100, string $suffix = '...'): string {
    if (!$text) return '';
    $text = strip_tags($text);
    if (mb_strlen($text) <= $limit) return $text;
    return mb_substr($text, 0, $limit) . $suffix;
}

/**
 * Capitalize setiap kata
 * titleCase('john doe') → "John Doe"
 */
function titleCase(string|null $text): string {
    if (!$text) return '';
    return mb_convert_case(trim($text), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Inisial nama untuk avatar
 * getInitials('John Doe') → "JD"
 */
function getInitials(string|null $name, int $length = 2): string {
    if (!$name) return '?';
    $parts = explode(' ', trim($name));
    $initials = '';
    foreach (array_slice($parts, 0, $length) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $initials ?: '?';
}

/**
 * Masking email
 * maskEmail('john.doe@gmail.com') → "jo***@gmail.com"
 */
function maskEmail(string|null $email): string {
    if (!$email || !str_contains($email, '@')) return '***';
    [$local, $domain] = explode('@', $email, 2);
    $visible = mb_substr($local, 0, 2);
    return $visible . str_repeat('*', max(1, mb_strlen($local) - 2)) . '@' . $domain;
}

/**
 * Masking nomor telepon
 * maskPhone('081234567890') → "0812****7890"
 */
function maskPhone(string|null $phone): string {
    if (!$phone) return '***';
    $len = strlen($phone);
    if ($len < 8) return str_repeat('*', $len);
    return substr($phone, 0, 4) . str_repeat('*', $len - 8) . substr($phone, -4);
}

/**
 * Masking nomor rekening/VA
 * maskAccountNumber('876893123456') → "876893xxxxxx"
 */
function maskAccountNumber(string|null $number): string {
    if (!$number) return '***';
    $len = strlen($number);
    if ($len <= 6) return $number;
    return substr($number, 0, 6) . str_repeat('x', $len - 6);
}

/**
 * Slug dari string
 * slugify('Pet Grooming - Full Service') → "pet-grooming-full-service"
 */
function slugify(string $text): string {
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^\pL\pN\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/', '-', trim($text));
    return $text;
}

/**
 * Highlight keyword dalam teks (untuk search result)
 */
function highlightKeyword(string $text, string $keyword): string {
    if (!$keyword) return htmlspecialchars($text);
    $escaped = preg_quote(htmlspecialchars($keyword), '/');
    return preg_replace(
        '/(' . $escaped . ')/i',
        '<mark class="highlight">$1</mark>',
        htmlspecialchars($text)
    );
}

/**
 * Strip HTML dan limit karakter
 */
function cleanText(string|null $text, int $limit = 0): string {
    if (!$text) return '';
    $clean = strip_tags(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));
    $clean = preg_replace('/\s+/', ' ', trim($clean));
    return $limit > 0 ? truncate($clean, $limit) : $clean;
}

// ============================================================
// STATUS FORMATTER
// ============================================================

/**
 * Badge HTML untuk status booking
 */
function formatBookingStatus(string|null $status): string {
    $map = [
        'pending'     => ['label' => 'Menunggu',    'class' => 'status-pending'],
        'confirmed'   => ['label' => 'Dikonfirmasi','class' => 'status-confirmed'],
        'in_progress' => ['label' => 'Berlangsung', 'class' => 'status-in-progress'],
        'walking'     => ['label' => 'Berjalan',    'class' => 'status-in-progress'],
        'on_trip'     => ['label' => 'Dalam Perjalanan','class'=>'status-in-progress'],
        'completed'   => ['label' => 'Selesai',     'class' => 'status-completed'],
        'cancelled'   => ['label' => 'Dibatalkan',  'class' => 'status-cancelled'],
        'refunded'    => ['label' => 'Dikembalikan','class' => 'status-refunded'],
        'no_show'     => ['label' => 'Tidak Hadir', 'class' => 'status-cancelled'],
        'checked_in'  => ['label' => 'Check In',    'class' => 'status-confirmed'],
        'checked_out' => ['label' => 'Check Out',   'class' => 'status-completed'],
        'scheduled'   => ['label' => 'Terjadwal',   'class' => 'status-confirmed'],
        'assigned'    => ['label' => 'Ditugaskan',  'class' => 'status-pending'],
        'picking_up'  => ['label' => 'Menjemput',   'class' => 'status-in-progress'],
    ];
    $status  = strtolower($status ?? 'pending');
    $info    = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'status-default'];
    return sprintf('<span class="status-badge %s">%s</span>', $info['class'], $info['label']);
}

/**
 * Badge HTML untuk status pembayaran
 */
function formatPaymentStatus(string|null $status): string {
    $map = [
        'pending'   => ['label' => 'Menunggu Bayar', 'class' => 'payment-pending'],
        'paid'      => ['label' => 'Lunas',          'class' => 'payment-paid'],
        'failed'    => ['label' => 'Gagal',          'class' => 'payment-failed'],
        'refunded'  => ['label' => 'Dikembalikan',   'class' => 'payment-refunded'],
        'cancelled' => ['label' => 'Dibatalkan',     'class' => 'payment-cancelled'],
        'partial'   => ['label' => 'Sebagian',       'class' => 'payment-partial'],
    ];
    $status = strtolower($status ?? 'pending');
    $info   = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'payment-default'];
    return sprintf('<span class="payment-badge %s">%s</span>', $info['class'], $info['label']);
}

/**
 * Label teks untuk tipe layanan
 * formatServiceType('grooming') → "Pet Grooming"
 */
function formatServiceType(string|null $type): string {
    $map = [
        'grooming' => 'Pet Grooming',
        'walking'  => 'Pet Walking',
        'hotel'    => 'Pet Hotel',
        'taxi'     => 'Pet Taxi',
        'shop'     => 'Pet Shop',
    ];
    return $map[strtolower($type ?? '')] ?? ucfirst($type ?? '-');
}

/**
 * Icon emoji/class untuk tipe layanan
 */
function getServiceIcon(string|null $type): string {
    $map = [
        'grooming' => '✂️',
        'walking'  => '🦮',
        'hotel'    => '🏨',
        'taxi'     => '🚗',
        'shop'     => '🛍️',
    ];
    return $map[strtolower($type ?? '')] ?? '🐾';
}

/**
 * Warna CSS untuk service type
 */
function getServiceColor(string|null $type): string {
    $map = [
        'grooming' => '#E07B39',
        'walking'  => '#4CAF50',
        'hotel'    => '#9C6FDE',
        'taxi'     => '#2196F3',
        'shop'     => '#FF9800',
    ];
    return $map[strtolower($type ?? '')] ?? '#888888';
}

/**
 * Badge HTML untuk stok produk
 */
function formatStockStatus(int $stock): string {
    if ($stock <= 0)  return '<span class="stock-badge stock-empty">Habis</span>';
    if ($stock <= 5)  return '<span class="stock-badge stock-low">Stok Menipis</span>';
    if ($stock <= 20) return '<span class="stock-badge stock-medium">Stok Terbatas</span>';
    return '<span class="stock-badge stock-ok">Tersedia</span>';
}

/**
 * Badge HTML untuk peringkat admin
 */
function formatAdminRole(string|null $role): string {
    $map = [
        'superadmin' => ['label' => 'Super Admin', 'class' => 'role-super'],
        'admin'      => ['label' => 'Admin',       'class' => 'role-admin'],
        'staff'      => ['label' => 'Staff',       'class' => 'role-staff'],
        'groomer'    => ['label' => 'Groomer',     'class' => 'role-groomer'],
        'walker'     => ['label' => 'Walker',      'class' => 'role-walker'],
        'driver'     => ['label' => 'Driver',      'class' => 'role-driver'],
    ];
    $role = strtolower($role ?? 'staff');
    $info = $map[$role] ?? ['label' => ucfirst($role), 'class' => 'role-default'];
    return sprintf('<span class="role-badge %s">%s</span>', $info['class'], $info['label']);
}

// ============================================================
// RATING & REVIEW
// ============================================================

/**
 * Render bintang rating HTML
 * formatRatingStars(4.5) → HTML bintang
 */
function formatRatingStars(float|null $rating, bool $showNumber = false): string {
    $rating  = max(0, min(5, (float)($rating ?? 0)));
    $full    = (int)$rating;
    $half    = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty   = 5 - $full - $half;

    $html  = '<span class="rating-stars">';
    $html .= str_repeat('<i class="star star-full">★</i>', $full);
    $html .= str_repeat('<i class="star star-half">★</i>', $half);
    $html .= str_repeat('<i class="star star-empty">☆</i>', $empty);
    $html .= '</span>';

    if ($showNumber) {
        $html .= sprintf('<span class="rating-number">%.1f</span>', $rating);
    }
    return $html;
}

/**
 * Format angka rating
 * formatRating(4.789) → "4.8"
 */
function formatRating(float|null $rating, int $decimals = 1): string {
    return number_format((float)($rating ?? 0), $decimals, '.', '');
}

// ============================================================
// FILE & IMAGE
// ============================================================

/**
 * Format ukuran file
 * formatFileSize(1048576) → "1 MB"
 */
function formatFileSize(int $bytes): string {
    $units = ['B','KB','MB','GB','TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Ambil URL avatar atau fallback placeholder
 */
function getAvatarUrl(string|null $path, string $name = '', string $size = '80'): string {
    if ($path && file_exists($_SERVER['DOCUMENT_ROOT'] . '/pawcare/' . ltrim($path, '/'))) {
        return APP_URL . '/' . ltrim($path, '/');
    }
    // DiceBear avatar fallback
    $initials = urlencode(getInitials($name ?: 'User'));
    return "https://api.dicebear.com/7.x/initials/svg?seed={$initials}&size={$size}&backgroundColor=E07B39&textColor=ffffff";
}

/**
 * Ambil URL gambar produk atau fallback
 */
function getProductImageUrl(string|null $path): string {
    if ($path && file_exists($_SERVER['DOCUMENT_ROOT'] . '/pawcare/' . ltrim($path, '/'))) {
        return APP_URL . '/' . ltrim($path, '/');
    }
    return APP_URL . '/assets/images/products/placeholder.png';
}

/**
 * Ekstensi file yang diizinkan untuk gambar
 */
function isAllowedImageType(string $filename): bool {
    $allowed = ['jpg','jpeg','png','webp','gif'];
    $ext     = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, $allowed);
}

/**
 * Buat nama file upload unik
 * generateUploadFilename('foto.jpg') → "1716220800_a1b2c3.jpg"
 */
function generateUploadFilename(string $originalName): string {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
}

// ============================================================
// ORDER / BOOKING ID
// ============================================================

/**
 * Generate Order ID berformat
 * generateOrderId('GRM') → "GRM-20240520-A1B2C3"
 */
function generateOrderId(string $prefix = 'ORD'): string {
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Prefix dari service type
 * getServicePrefix('grooming') → "GRM"
 */
function getServicePrefix(string $serviceType): string {
    $map = [
        'grooming' => 'GRM',
        'walking'  => 'WLK',
        'hotel'    => 'HTL',
        'taxi'     => 'TAX',
        'shop'     => 'SHP',
    ];
    return $map[strtolower($serviceType)] ?? 'ORD';
}

/**
 * Generate booking ID berdasarkan service
 */
function generateBookingId(string $serviceType): string {
    return generateOrderId(getServicePrefix($serviceType));
}

// ============================================================
// LOCATION & ADDRESS
// ============================================================

/**
 * Singkat alamat panjang
 * shortAddress('Jl. Thamrin Boulevard No.1900, Kp. Dua, Kab. Kota') → "Jl. Thamrin Boulevard..."
 */
function shortAddress(string|null $address, int $limit = 40): string {
    return truncate($address, $limit);
}

/**
 * Format jarak
 * formatDistance(1500) → "1.5 km"
 */
function formatDistance(int|float $meters): string {
    if ($meters < 1000) return $meters . ' m';
    return number_format($meters / 1000, 1, '.', '') . ' km';
}

// ============================================================
// TABLE & PAGINATION
// ============================================================

/**
 * Info halaman pagination
 * paginationInfo(1, 10, 156) → "Menampilkan 1 - 10 dari 156 data"
 */
function paginationInfo(int $page, int $perPage, int $total): string {
    $from = ($page - 1) * $perPage + 1;
    $to   = min($page * $perPage, $total);
    if ($total === 0) return 'Tidak ada data';
    return "Menampilkan {$from} - {$to} dari {$total} data";
}

/**
 * Total halaman
 */
function totalPages(int $total, int $perPage): int {
    return (int)ceil($total / max(1, $perPage));
}

/**
 * Offset SQL dari page
 */
function getOffset(int $page, int $perPage): int {
    return max(0, ($page - 1) * $perPage);
}

// ============================================================
// ARRAY & DATA
// ============================================================

/**
 * Ambil item dari array berdasarkan id
 */
function findById(array $items, int|string $id, string $key = 'id'): ?array {
    foreach ($items as $item) {
        if (isset($item[$key]) && $item[$key] == $id) return $item;
    }
    return null;
}

/**
 * Group array by key
 */
function groupBy(array $items, string $key): array {
    $result = [];
    foreach ($items as $item) {
        if (isset($item[$key])) {
            $result[$item[$key]][] = $item;
        }
    }
    return $result;
}

/**
 * Pluck satu kolom dari array of arrays
 */
function pluck(array $items, string $key): array {
    return array_column($items, $key);
}

/**
 * Safe array get dengan default value
 */
function arrayGet(array $data, string $key, mixed $default = null): mixed {
    return $data[$key] ?? $default;
}

// ============================================================
// HTML HELPERS
// ============================================================

/**
 * Escape HTML output yang aman
 */
function e(string|null $text): string {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Output JSON safe
 */
function jsonSafe(mixed $data): string {
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}

/**
 * Selected HTML attribute helper
 */
function selected(mixed $value, mixed $compare): string {
    return $value == $compare ? ' selected' : '';
}

/**
 * Checked HTML attribute helper
 */
function checked(mixed $value, mixed $compare): string {
    return $value == $compare ? ' checked' : '';
}

/**
 * Active class helper untuk navbar
 */
function activeClass(string $currentPage, string $page, string $class = 'active'): string {
    return $currentPage === $page ? $class : '';
}

/**
 * Active nav item check berdasarkan URL
 */
function isActivePage(string $pagePath): bool {
    $current = $_SERVER['PHP_SELF'] ?? '';
    return str_contains($current, $pagePath);
}

// ============================================================
// PRICE BREAKDOWN HTML
// ============================================================

/**
 * Render tabel price breakdown HTML
 */
function renderPriceBreakdown(array $breakdown, bool $compact = false): string {
    $class = $compact ? 'price-breakdown compact' : 'price-breakdown';
    $html  = '<div class="' . $class . '">';

    if (isset($breakdown['subtotal'])) {
        $html .= '<div class="price-row"><span>Subtotal</span><span>' . formatRupiah($breakdown['subtotal']) . '</span></div>';
    }
    if (isset($breakdown['service_fee']) && $breakdown['service_fee'] > 0) {
        $html .= '<div class="price-row"><span>Biaya Layanan</span><span>' . formatRupiah($breakdown['service_fee']) . '</span></div>';
    }
    if (isset($breakdown['tax']) && $breakdown['tax'] > 0) {
        $html .= '<div class="price-row"><span>Pajak (11%)</span><span>' . formatRupiah($breakdown['tax']) . '</span></div>';
    }
    if (isset($breakdown['discount']) && $breakdown['discount'] > 0) {
        $html .= '<div class="price-row discount-row"><span>Diskon</span><span>-' . formatRupiah($breakdown['discount']) . '</span></div>';
    }
    if (isset($breakdown['shipping']) && $breakdown['shipping'] > 0) {
        $html .= '<div class="price-row"><span>Ongkir</span><span>' . formatRupiah($breakdown['shipping']) . '</span></div>';
    }

    $total = $breakdown['total'] ?? $breakdown['subtotal'] ?? 0;
    $html .= '<div class="price-row total-row"><span><strong>Total</strong></span><span><strong>' . formatRupiah($total) . '</strong></span></div>';
    $html .= '</div>';
    return $html;
}

// ============================================================
// HOTEL SPECIFIC
// ============================================================

/**
 * Format tipe kamar hotel
 */
function formatRoomType(string|null $type): string {
    $map = [
        'standard'  => 'Standard Room',
        'deluxe'    => 'Deluxe Suite',
        'suite'     => 'Royal Penthouse',
        'penthouse' => 'Royal Penthouse',
        'premium'   => 'Premium Suite',
    ];
    return $map[strtolower($type ?? '')] ?? ucfirst($type ?? '-');
}

/**
 * Format tag fasilitas hotel
 */
function formatHotelTags(array $tags): string {
    $html = '<div class="hotel-tags">';
    foreach ($tags as $tag) {
        $html .= '<span class="hotel-tag">' . e(strtoupper($tag)) . '</span>';
    }
    $html .= '</div>';
    return $html;
}

// ============================================================
// WALKING SPECIFIC
// ============================================================

/**
 * Format paket walking
 */
function formatWalkingPackage(int $minutes): array {
    $packages = [
        30 => ['label' => '30 Menit', 'desc' => 'Easy Walk',    'price' => 30000],
        60 => ['label' => '60 Menit', 'desc' => 'More Active',  'price' => 50000],
        90 => ['label' => '90 Menit', 'desc' => 'Walks & Play', 'price' => 70000],
    ];
    return $packages[$minutes] ?? ['label' => $minutes . ' Menit', 'desc' => '', 'price' => 0];
}

// ============================================================
// TAXI SPECIFIC
// ============================================================

/**
 * Format tipe layanan taxi
 */
function formatTaxiService(string|null $type): array {
    $map = [
        'standard' => ['label' => 'Standart', 'desc' => 'Comfortable & affordable', 'price' => 35000, 'icon' => '🚗'],
        'express'  => ['label' => 'Express',  'desc' => 'Fastest route',             'price' => 40000, 'icon' => '⚡'],
    ];
    return $map[strtolower($type ?? 'standard')] ?? $map['standard'];
}

// ============================================================
// GROOMING SPECIFIC
// ============================================================

/**
 * Format tipe grooming
 */
function formatGroomingType(string|null $type): array {
    $map = [
        'quick_refresh' => ['label' => 'Quick Refresh',  'desc' => 'Bath, brush out, and perfume mist.', 'duration' => '45-60 Mns', 'price' => 250000],
        'de_shedding'   => ['label' => 'De-Shedding',   'desc' => 'Specialized fur removal & coat treatment.', 'duration' => '90 Mns', 'price' => 450000],
        'puppy_first'   => ['label' => "Puppy's First", 'desc' => 'Gentle introduction to grooming tools.', 'duration' => '60-90 Mns', 'price' => 300000],
        'full_grooming' => ['label' => 'Full Grooming',  'desc' => 'Complete grooming package.', 'duration' => '120-180 Mns', 'price' => 550000],
        'basic'         => ['label' => 'Basic Grooming', 'desc' => 'Bath and basic trim.', 'duration' => '60 Mns', 'price' => 150000],
        'premium'       => ['label' => 'Premium Grooming', 'desc' => 'Full service grooming + spa.', 'duration' => '180 Mns', 'price' => 450000],
    ];
    return $map[strtolower($type ?? 'basic')] ?? $map['basic'];
}

// ============================================================
// SOCIAL MEDIA
// ============================================================

/**
 * Format handle sosmed
 */
function formatSocialHandle(string $platform, string $handle): string {
    $base = [
        'instagram' => 'https://instagram.com/',
        'tiktok'    => 'https://tiktok.com/@',
        'twitter'   => 'https://twitter.com/',
        'youtube'   => 'https://youtube.com/@',
    ];
    $url = ($base[strtolower($platform)] ?? '#') . ltrim($handle, '@');
    return sprintf('<a href="%s" target="_blank" rel="noopener" class="social-link social-%s">%s</a>',
        e($url), e(strtolower($platform)), e('@' . ltrim($handle, '@'))
    );
}
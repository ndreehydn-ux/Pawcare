<?php
/**
 * PawCare - Core Configuration
 * Database: MySQL (pawcare)
 * Password default untuk semua user di SQL: password
 */

// ============================================================
// APP SETTINGS
// ============================================================
define('APP_NAME', 'PawCare');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/pawcare');
define('APP_ENV', 'development'); // development | production

// Session config
define('SESSION_NAME', 'pawcare_session');
define('SESSION_LIFETIME', 86400); // 24 hours in seconds

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ============================================================
// DATABASE CONNECTION
// ============================================================
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'pawcare');
define('DB_USER',    'root');
define('DB_PASS',    '');          // Ganti jika XAMPP kamu pakai password
define('DB_CHARSET', 'utf8mb4');

/**
 * Singleton PDO connection
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            if (APP_ENV === 'development') {
                die('<div style="font-family:monospace;background:#fee;border:1px solid #f00;padding:20px;margin:20px;border-radius:8px;">
                    <strong>Database Connection Error:</strong><br>' .
                    htmlspecialchars($e->getMessage()) .
                    '<br><br><small>Pastikan:<br>
                    1. XAMPP MySQL sudah running<br>
                    2. Database <strong>pawcare</strong> sudah dibuat dan SQL sudah di-import<br>
                    3. DB_USER dan DB_PASS di config/config.php sudah benar</small>
                </div>');
            } else {
                die('Service unavailable. Please try again later.');
            }
        }
    }
    return $pdo;
}

// ============================================================
// DATABASE HELPER FUNCTIONS
// ============================================================

/** Fetch single row */
function dbRow(string $sql, array $params = []): ?array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Fetch all rows */
function dbRows(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Execute INSERT / UPDATE / DELETE — returns affected rows */
function dbExec(string $sql, array $params = []): int {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/** INSERT — returns last insert ID */
function dbInsert(string $sql, array $params = []): string {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return db()->lastInsertId();
}

/** COUNT query */
function dbCount(string $sql, array $params = []): int {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

// ============================================================
// USER / AUTH QUERY HELPERS
// ============================================================

function getCustomerByEmail(string $email): ?array {
    return dbRow(
        "SELECT * FROM users WHERE email = ? AND role = 'customer' AND is_active = 1 LIMIT 1",
        [strtolower(trim($email))]
    );
}

function getAdminByEmail(string $email): ?array {
    return dbRow(
        "SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1",
        [strtolower(trim($email))]
    );
}

function getCustomerById(int $id): ?array {
    return dbRow("SELECT * FROM users WHERE id = ? AND role = 'customer' LIMIT 1", [$id]);
}

function getAdminById(int $id): ?array {
    return dbRow("SELECT * FROM admins WHERE id = ? LIMIT 1", [$id]);
}

function getProductById(int $id): ?array {
    return dbRow("SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1", [$id]);
}

function getGroomerById(int $id): ?array {
    return dbRow(
        "SELECT * FROM staff WHERE id = ? AND department = 'grooming' AND is_active = 1 LIMIT 1",
        [$id]
    );
}

function getHotelById(int $id): ?array {
    return dbRow("SELECT * FROM pet_hotels WHERE id = ? AND is_active = 1 LIMIT 1", [$id]);
}

function getBookingsByCustomer(int $customerId): array {
    $rows = dbRows(
        "SELECT *,
            service_type  AS type,
            booking_date  AS date,
            booking_time  AS time,
            total_amount  AS total
         FROM bookings
         WHERE user_id = ?
         ORDER BY created_at DESC",
        [$customerId]
    );
    return $rows;
}

function getProductsByCategory(string $category): array {
    if ($category === 'all') {
        return dbRows("SELECT * FROM products WHERE is_active = 1 ORDER BY is_featured DESC, sold DESC");
    }
    return dbRows(
        "SELECT * FROM products WHERE category = ? AND is_active = 1 ORDER BY sold DESC",
        [$category]
    );
}

// ============================================================
// GROOMING
// ============================================================

function getAllGroomers(): array {
    $rows = dbRows(
        "SELECT * FROM staff WHERE department = 'grooming' AND is_active = 1 ORDER BY rating DESC"
    );
    foreach ($rows as &$r) {
        $r['specialties'] = json_decode($r['specialties'] ?? '[]', true) ?: [];
    }
    return $rows;
}

function getAllGroomingPackages(): array {
    return dbRows(
        "SELECT * FROM grooming_packages WHERE is_active = 1 ORDER BY sort_order ASC"
    );
}

// ============================================================
// WALKING
// ============================================================

function getAllWalkers(): array {
    return dbRows(
        "SELECT * FROM staff WHERE department = 'walking' AND is_active = 1 ORDER BY rating DESC"
    );
}

function getAllWalkingDurations(): array {
    return dbRows("SELECT * FROM walking_durations WHERE is_active = 1 ORDER BY minutes ASC");
}

// ============================================================
// HOTEL
// ============================================================

function getAllHotels(?string $city = null): array {
    if ($city) {
        $rows = dbRows(
            "SELECT * FROM pet_hotels WHERE city = ? AND is_active = 1 ORDER BY rating DESC",
            [$city]
        );
    } else {
        $rows = dbRows(
            "SELECT * FROM pet_hotels WHERE is_active = 1 ORDER BY city, rating DESC"
        );
    }
    foreach ($rows as &$r) {
        $r['tags'] = json_decode($r['tags'] ?? '[]', true) ?: [];
    }
    return $rows;
}

function getHotelRooms(int $hotelId): array {
    return dbRows(
        "SELECT * FROM hotel_rooms WHERE hotel_id = ? ORDER BY price ASC",
        [$hotelId]
    );
}

// ============================================================
// TAXI
// ============================================================

function getAllDrivers(): array {
    return dbRows(
        "SELECT * FROM staff WHERE department = 'taxi' AND is_active = 1 ORDER BY rating DESC"
    );
}

function getAllTaxiServices(): array {
    return dbRows("SELECT * FROM taxi_services WHERE is_active = 1 ORDER BY price ASC");
}

// ============================================================
// PRODUCTS / SHOP
// ============================================================

function getAllProducts(string $category = 'all', string $search = '', string $sort = 'popular'): array {
    $where  = ['p.is_active = 1'];
    $params = [];

    if ($category !== 'all') {
        $where[]  = 'p.category = ?';
        $params[] = $category;
    }
    if ($search !== '') {
        $where[]  = 'p.name LIKE ?';
        $params[] = '%' . $search . '%';
    }

    $orderBy = match ($sort) {
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'rating'     => 'p.rating DESC',
        'newest'     => 'p.created_at DESC',
        default      => 'p.is_featured DESC, p.sold DESC',
    };

    $sql = 'SELECT * FROM products p WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy;
    return dbRows($sql, $params);
}

// ============================================================
// REVIEWS
// ============================================================

function getPublishedReviews(int $limit = 10): array {
    return dbRows(
        "SELECT r.*, u.name AS customer, u.avatar
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         WHERE r.is_published = 1
         ORDER BY r.created_at DESC
         LIMIT ?",
        [$limit]
    );
}

// ============================================================
// FAQ
// ============================================================

function getAllFaq(): array {
    return dbRows("SELECT * FROM faq WHERE is_active = 1 ORDER BY sort_order ASC");
}

// ============================================================
// SAVED ADDRESSES
// ============================================================

function getSavedAddresses(int $userId): array {
    return dbRows(
        "SELECT * FROM saved_addresses WHERE user_id = ? ORDER BY is_default DESC",
        [$userId]
    );
}

// ============================================================
// REGISTER CUSTOMER
// ============================================================

function registerCustomerDB(string $name, string $email, string $password, string $phone): array {
    $existing = dbRow("SELECT id FROM users WHERE email = ?", [strtolower($email)]);
    if ($existing) {
        return ['success' => false, 'message' => 'Email sudah terdaftar.'];
    }

    $id = dbInsert(
        "INSERT INTO users (name, email, password, phone, role, is_active, created_at, updated_at)
         VALUES (?, ?, ?, ?, 'customer', 1, NOW(), NOW())",
        [
            trim($name),
            strtolower(trim($email)),
            password_hash($password, PASSWORD_DEFAULT),
            trim($phone),
        ]
    );

    $user = getCustomerById((int) $id);
    return ['success' => true, 'user' => $user];
}

// ============================================================
// BOOKING HELPERS
// ============================================================

function createBooking(array $data): string {
    $id = $data['id'] ?? generateOrderId(strtoupper(substr($data['service_type'] ?? 'ORD', 0, 3)));
    dbExec(
        "INSERT INTO bookings (id, user_id, service_type, pet_name, staff_id, hotel_id, room_id,
            package_id, duration_id, taxi_service_id, booking_date, booking_time,
            check_in, check_out, nights, pickup_address, destination,
            status, base_price, service_fee, tax_amount, total_amount,
            payment_method, payment_status, notes, created_at, updated_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())",
        [
            $id,
            $data['user_id'],
            $data['service_type'],
            $data['pet_name']        ?? null,
            $data['staff_id']        ?? null,
            $data['hotel_id']        ?? null,
            $data['room_id']         ?? null,
            $data['package_id']      ?? null,
            $data['duration_id']     ?? null,
            $data['taxi_service_id'] ?? null,
            $data['booking_date']    ?? date('Y-m-d'),
            $data['booking_time']    ?? null,
            $data['check_in']        ?? null,
            $data['check_out']       ?? null,
            $data['nights']          ?? 0,
            $data['pickup_address']  ?? null,
            $data['destination']     ?? null,
            $data['status']          ?? 'pending',
            $data['base_price']      ?? 0,
            $data['service_fee']     ?? 0,
            $data['tax_amount']      ?? 0,
            $data['total_amount']    ?? 0,
            $data['payment_method']  ?? null,
            $data['payment_status']  ?? 'unpaid',
            $data['notes']           ?? null,
        ]
    );
    return $id;
}

function getBookingById(string $bookingId): ?array {
    return dbRow("SELECT * FROM bookings WHERE id = ? LIMIT 1", [$bookingId]);
}

function updateBookingStatus(string $bookingId, string $status): void {
    dbExec(
        "UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?",
        [$status, $bookingId]
    );
}

// ============================================================
// ADMIN STATS (query langsung ke DB)
// ============================================================

function getAdminStats(): array {
    return [
        'grooming' => [
            'total_orders'  => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type = 'grooming'"),
            'in_progress'   => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type = 'grooming' AND status = 'in_progress'"),
            'completed'     => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type = 'grooming' AND status = 'completed'"),
            'cancelled'     => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type = 'grooming' AND status = 'cancelled'"),
            'total_revenue' => (int)(dbRow("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE service_type='grooming' AND payment_status='paid'")['t'] ?? 0),
        ],
        'hotel' => [
            'total_rooms'      => dbCount("SELECT COUNT(*) FROM hotel_rooms"),
            'occupied'         => dbCount("SELECT COUNT(*) FROM hotel_rooms WHERE status = 'occupied'"),
            'arrivals_today'   => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='hotel' AND check_in = CURDATE()"),
            'departures_today' => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='hotel' AND check_out = CURDATE()"),
            'total_revenue'    => (int)(dbRow("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE service_type='hotel' AND payment_status='paid'")['t'] ?? 0),
        ],
        'walking' => [
            'total_orders'  => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type = 'walking'"),
            'in_progress'   => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='walking' AND status='walking'"),
            'completed'     => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='walking' AND status='completed'"),
            'total_revenue' => (int)(dbRow("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE service_type='walking' AND payment_status='paid'")['t'] ?? 0),
        ],
        'taxi' => [
            'total_orders'  => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type = 'taxi'"),
            'live_rides'    => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='taxi' AND status='on_trip'"),
            'completed'     => dbCount("SELECT COUNT(*) FROM bookings WHERE service_type='taxi' AND status='completed'"),
            'total_revenue' => (int)(dbRow("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE service_type='taxi' AND payment_status='paid'")['t'] ?? 0),
        ],
        'shop' => [
            'total_orders'    => dbCount("SELECT COUNT(*) FROM shop_orders"),
            'total_revenue'   => (int)(dbRow("SELECT COALESCE(SUM(total_amount),0) AS t FROM shop_orders WHERE payment_status='paid'")['t'] ?? 0),
            'low_stock_items' => dbCount("SELECT COUNT(*) FROM products WHERE stock < 10 AND is_active = 1"),
        ],
        'overall' => [
            'total_income'    => (int)(dbRow("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE payment_status='paid'")['t'] ?? 0),
            'transactions'    => dbCount("SELECT COUNT(*) FROM bookings WHERE payment_status='paid'"),
            'total_customers' => dbCount("SELECT COUNT(*) FROM users WHERE role='customer' AND is_active=1"),
            'avg_rating'      => round((float)(dbRow("SELECT COALESCE(AVG(rating),0) AS t FROM reviews WHERE is_published=1")['t'] ?? 0), 1),
        ],
    ];
}

function getIncomeChartData(): array {
    $rows = dbRows(
        "SELECT DATE_FORMAT(created_at, '%b') AS label,
                COALESCE(SUM(total_amount), 0) AS total
         FROM bookings
         WHERE payment_status = 'paid'
           AND created_at >= DATE_SUB(NOW(), INTERVAL 7 MONTH)
         GROUP BY DATE_FORMAT(created_at, '%Y-%m')
         ORDER BY MIN(created_at) ASC
         LIMIT 7"
    );
    return [
        'labels' => array_column($rows, 'label'),
        'data'   => array_map('intval', array_column($rows, 'total')),
    ];
}

// ============================================================
// PAYMENT METHODS (static)
// ============================================================
$PAYMENT_METHODS = [
    'ewallet' => [
        ['id' => 'qris',  'name' => 'QRIS',   'logo' => 'assets/images/payment/qris.png'],
        ['id' => 'gopay', 'name' => 'GoPay',  'logo' => 'assets/images/payment/gopay.png'],
        ['id' => 'dana',  'name' => 'Dana',   'logo' => 'assets/images/payment/dana.png'],
        ['id' => 'ovo',   'name' => 'OVO',    'logo' => 'assets/images/payment/ovo.png'],
    ],
    'virtual_account' => [
        ['id' => 'bca',    'name' => 'BCA Virtual Account',    'logo' => 'assets/images/payment/bca.png',    'va_number' => '876893xxxxxxxx'],
        ['id' => 'mandiri','name' => 'Mandiri Virtual Account','logo' => 'assets/images/payment/mandiri.png','va_number' => '70012xxxxxxxx'],
    ],
];

// ============================================================
// TIME SLOTS (static)
// ============================================================
$TIME_SLOTS = [
    '08:00', '08:30', '09:00', '09:30',
    '10:00', '10:30', '11:00', '11:30',
    '13:00', '13:30', '14:00', '14:30',
    '15:00', '15:30', '16:00', '16:30',
];

// ============================================================
// TAX RATES
// ============================================================
define('SERVICE_TAX_RATE', 0.05);
define('TAX_RATE', 0.11);

// ============================================================
// UTILITY HELPERS
// ============================================================

function formatRupiah(int|null $amount): string {
    return 'Rp ' . number_format((int)($amount ?? 0), 0, ',', '.');
}

function generateOrderId(string $prefix = 'ORD'): string {
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function getById(array $array, int $id): ?array {
    foreach ($array as $item) {
        if (isset($item['id']) && (int)$item['id'] === $id) return $item;
    }
    return null;
}
// ============================================================
// DUMMY FALLBACK DATA (used when DB is offline / for admin pages)
// ============================================================

// Try to load from DB; fallback to dummy arrays
try {
    $ADMIN_STATS       = getAdminStats();
    $INCOME_CHART_DATA = getIncomeChartData();
    $DUMMY_GROOMERS    = getAllGroomers();
    $DUMMY_PRODUCTS    = getAllProducts();
    $DUMMY_BOOKINGS    = dbRows("SELECT *, service_type, booking_date AS date, booking_time AS time, total_amount AS price, CONCAT(customer_name,' ') AS cname FROM bookings LEFT JOIN users ON users.id = bookings.user_id ORDER BY created_at DESC LIMIT 100") ?: [];
    $DUMMY_FAQ         = getAllFaq() ?: [];
    $DUMMY_REVIEWS     = getPublishedReviews(10) ?: [];
} catch (Throwable $e) {
    // DB offline — use static dummy arrays
    $DUMMY_GROOMERS = [
        ['id'=>1,'name'=>'Natalie Saputra',    'photo'=>'','rating'=>5.0,'completed'=>48,'experience'=>'12 Years','specialties'=>['TOY BREEDS','SCISSOR CUT','SKIN CARE'],'status'=>'available','department'=>'grooming'],
        ['id'=>2,'name'=>'Clarissa Agatha',    'photo'=>'','rating'=>5.0,'completed'=>38,'experience'=>'10 Years','specialties'=>['LARGE BREEDS','SHOW GROOMING','DE-SHEDDING'],'status'=>'available','department'=>'grooming'],
        ['id'=>3,'name'=>'Andree Hayden',      'photo'=>'','rating'=>4.9,'completed'=>42,'experience'=>'8 Years', 'specialties'=>['LARGE BREEDS','SHOW GROOMING','DE-SHEDDING'],'status'=>'available','department'=>'grooming'],
        ['id'=>4,'name'=>'Margaretha Lois',    'photo'=>'','rating'=>4.9,'completed'=>38,'experience'=>'7 Years', 'specialties'=>['TOY BREEDS','SCISSOR CUT','SKIN CARE'],'status'=>'available','department'=>'grooming'],
        ['id'=>5,'name'=>'Patricia Arlene',    'photo'=>'','rating'=>4.8,'completed'=>38,'experience'=>'7 Years', 'specialties'=>['LARGE BREEDS','SHOW GROOMING','DE-SHEDDING'],'status'=>'available','department'=>'grooming'],
        ['id'=>6,'name'=>'Sebastianus Pradipa','photo'=>'','rating'=>4.8,'completed'=>38,'experience'=>'12 Years','specialties'=>['TOY BREEDS','SCISSOR CUT','SKIN CARE'],'status'=>'available','department'=>'grooming'],
    ];
    $DUMMY_PRODUCTS = [
        ['id'=>1,'name'=>'Daging Sapi Premium Pelong Diets','category'=>'food',        'price'=>75000, 'old_price'=>90000, 'stock'=>50,'sold'=>210,'rating'=>4.8,'badge'=>'HOT SALE','image'=>'','description'=>'Premium beef for dogs.'],
        ['id'=>2,'name'=>'Mainan Anjing Bola Karet',        'category'=>'toy',         'price'=>54000, 'old_price'=>null,  'stock'=>35,'sold'=>185,'rating'=>4.7,'badge'=>'NEW',      'image'=>'','description'=>'Fun rubber ball.'],
        ['id'=>3,'name'=>'Camilan Tulang Kalsium Ayam',     'category'=>'snack',       'price'=>37000, 'old_price'=>null,  'stock'=>80,'sold'=>320,'rating'=>4.9,'badge'=>null,       'image'=>'','description'=>'Calcium rich chicken bone.'],
        ['id'=>4,'name'=>'Tali Anjing Dachshund Neon',      'category'=>'accessories', 'price'=>42500, 'old_price'=>null,  'stock'=>28,'sold'=>145,'rating'=>4.6,'badge'=>null,       'image'=>'','description'=>'Neon dog leash.'],
        ['id'=>5,'name'=>'Premium Cat Food Salmon',         'category'=>'food',        'price'=>120000,'old_price'=>135000,'stock'=>45,'sold'=>98, 'rating'=>4.8,'badge'=>'BEST',     'image'=>'','description'=>'Salmon cat food.'],
        ['id'=>6,'name'=>'Lolitas Lola Crunchy Bites',      'category'=>'snack',       'price'=>25000, 'old_price'=>null,  'stock'=>60,'sold'=>280,'rating'=>4.7,'badge'=>null,       'image'=>'','description'=>'Crunchy dog treats.'],
    ];
    $DUMMY_BOOKINGS = [
        ['id'=>'GRM-20240520-001','service_type'=>'grooming','pet_name'=>'Milo',   'cname'=>'Stella',   'customer_name'=>'Stella',   'groomer'=>'Clarissa Agatha',   'package'=>'Premium Grooming + Spa','date'=>'2024-05-20','time'=>'09:00','status'=>'in_progress','total_amount'=>450000,'price'=>450000,'staff_name'=>'Clarissa'],
        ['id'=>'GRM-20240520-002','service_type'=>'grooming','pet_name'=>'Buddy',  'cname'=>'Robert',   'customer_name'=>'Robert',   'groomer'=>'Sebastianus Pradipa','package'=>'Premium Grooming',     'date'=>'2024-05-20','time'=>'09:30','status'=>'completed', 'total_amount'=>450000,'price'=>450000,'staff_name'=>'Sebastianus'],
        ['id'=>'GRM-20240520-003','service_type'=>'grooming','pet_name'=>'Coco',   'cname'=>'Jessica',  'customer_name'=>'Jessica',  'groomer'=>'Andree Hayden',      'package'=>'Basic Grooming',       'date'=>'2024-05-20','time'=>'10:00','status'=>'in_progress','total_amount'=>250000,'price'=>250000,'staff_name'=>'Andree'],
        ['id'=>'HTL-20240520-001','service_type'=>'hotel',   'pet_name'=>'Charlie','cname'=>'Michael',  'customer_name'=>'Michael',  'hotel_name'=>'The Paws Mansion', 'room_type'=>'Deluxe Suite',       'date'=>'2024-05-20','time'=>null,   'status'=>'pending',    'total_amount'=>350000,'price'=>350000,'staff_name'=>'-','check_in'=>'2024-05-20','check_out'=>'2024-05-22'],
        ['id'=>'WLK-20240520-001','service_type'=>'walking', 'pet_name'=>'Max',    'cname'=>'David',    'customer_name'=>'David',    'walker'=>'Andi Prasetyo',        'duration'=>60,                    'date'=>'2024-05-20','time'=>'07:00','status'=>'walking',    'total_amount'=>50000, 'price'=>50000, 'staff_name'=>'Andi'],
        ['id'=>'TAX-20240520-001','service_type'=>'taxi',    'pet_name'=>'Luna',   'cname'=>'Sarah',    'customer_name'=>'Sarah',    'driver'=>'Budi Santoso',          'route'=>'Home → Vet Clinic',      'date'=>'2024-05-20','time'=>'08:30','status'=>'on_trip',    'total_amount'=>35000, 'price'=>35000, 'staff_name'=>'Budi'],
    ];
    $DUMMY_FAQ = [
        ['id'=>1,'q'=>'Berapa lama proses grooming?',                  'a'=>'Proses grooming berlangsung 1-3 jam tergantung paket.'],
        ['id'=>2,'q'=>'Apakah bisa booking grooming last minute?',      'a'=>'Bisa, tergantung ketersediaan slot groomer.'],
        ['id'=>3,'q'=>'Bagaimana cara membatalkan booking?',            'a'=>'Buka My Bookings → pilih booking → klik Batalkan.'],
        ['id'=>4,'q'=>'Apakah pet hotel tersedia 24 jam?',              'a'=>'Ya, pet hotel kami beroperasi 24/7 dengan pengawasan.'],
    ];
    $DUMMY_REVIEWS = [
        ['id'=>1,'customer'=>'Andi Wijaya',   'pet'=>'Max',    'service'=>'grooming','rating'=>5,'comment'=>'Natalie sangat profesional! Max terlihat bersih dan cantik sekali.','date'=>'2024-05-15'],
        ['id'=>2,'customer'=>'Siti Rahma',    'pet'=>'Bella',  'service'=>'hotel',   'rating'=>5,'comment'=>'Pet hotel terbaik! Staff sangat perhatian dan fasilitas mewah.','date'=>'2024-05-10'],
        ['id'=>3,'customer'=>'Budi Santoso',  'pet'=>'Coco',   'service'=>'walking', 'rating'=>5,'comment'=>'Walker sangat berpengalaman. Coco pulang dengan senang dan kelelahan!','date'=>'2024-05-08'],
        ['id'=>4,'customer'=>'Maya Putri',    'pet'=>'Rocky',  'service'=>'taxi',    'rating'=>5,'comment'=>'Perjalanan aman dan nyaman. Driver sangat hati-hati dengan Rocky.','date'=>'2024-05-05'],
        ['id'=>5,'customer'=>'Reza Firmansyah','pet'=>'Luna',  'service'=>'grooming','rating'=>4,'comment'=>'Hasil grooming bagus. Luna kelihatan lebih rapi dari biasanya!','date'=>'2024-05-03'],
    ];
    $ADMIN_STATS = [
        'grooming' => ['total_orders'=>18,'in_progress'=>7,'completed'=>9,'cancelled'=>2,'total_revenue'=>50300000],
        'hotel'    => ['total_rooms'=>30,'occupied'=>24,'arrivals_today'=>5,'departures_today'=>8,'occupancy_rate'=>80,'total_revenue'=>37850000],
        'walking'  => ['total_orders'=>24,'in_progress'=>3,'completed'=>19,'cancelled'=>2,'total_revenue'=>18900000],
        'taxi'     => ['total_orders'=>45,'live_rides'=>4,'completed'=>38,'cancelled'=>3,'total_revenue'=>18750000],
        'shop'     => ['total_orders'=>148,'total_revenue'=>2450000,'low_stock_items'=>3],
        'overall'  => ['total_income'=>78700000,'avg_daily_income'=>13988000,'transactions'=>342,'total_customers'=>1432,'avg_rating'=>4.8,'refunds'=>2100000],
    ];
    $INCOME_CHART_DATA = [
        'labels' => ['Jan','Feb','Mar','Apr','May','Jun','Jul'],
        'data'   => [32000000,45000000,38000000,52000000,61000000,55000000,78700000],
    ];
}
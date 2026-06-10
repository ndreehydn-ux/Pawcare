<?php
/**
 * PawCare - Middleware
 * Session protection, role-based access, CSRF, sanitization
 * Auth functions sekarang query ke MySQL via config.php
 */

require_once __DIR__ . '/config.php';

// ============================================================
// AUTH MIDDLEWARE
// ============================================================

function requireCustomerAuth(): void {
    if (!isCustomerLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        $_SESSION['flash']['error'] = 'Silakan login terlebih dahulu.';
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }
}

function requireAdminAuth(): void {
    if (!isAdminLoggedIn()) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'] ?? '/admin/dashboard.php';
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

function redirectIfCustomerLoggedIn(string $to = ''): void {
    if (isCustomerLoggedIn()) {
        header('Location: ' . ($to ?: APP_URL . '/customer/home.php'));
        exit;
    }
}

function redirectIfAdminLoggedIn(string $to = ''): void {
    if (isAdminLoggedIn()) {
        header('Location: ' . ($to ?: APP_URL . '/admin/dashboard.php'));
        exit;
    }
}

// ============================================================
// SESSION HELPERS
// ============================================================

function isCustomerLoggedIn(): bool {
    return isset($_SESSION['user_id'])
        && isset($_SESSION['user_role'])
        && $_SESSION['user_role'] === 'customer';
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id'])
        && isset($_SESSION['admin_role'])
        && in_array($_SESSION['admin_role'], ['admin', 'superadmin']);
}

function getCurrentCustomer(): ?array {
    if (!isCustomerLoggedIn()) return null;
    return getCustomerById((int) $_SESSION['user_id']);
}

function getCurrentAdmin(): ?array {
    if (!isAdminLoggedIn()) return null;
    // Try DB first; fall back to session data if DB offline
    try {
        $admin = getAdminById((int) $_SESSION['admin_id']);
        if ($admin) return $admin;
    } catch (Throwable $e) { /* fall through */ }
    // Session fallback
    return [
        'id'         => $_SESSION['admin_id'],
        'name'       => $_SESSION['admin_name']  ?? 'Admin',
        'email'      => $_SESSION['admin_email'] ?? '',
        'role'       => $_SESSION['admin_role']  ?? 'admin',
        'avatar'     => $_SESSION['admin_avatar'] ?? '',
        'is_active'  => 1,
    ];
}

function loginCustomer(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = 'customer';
    $_SESSION['user_avatar']= $user['avatar'] ?? '';
    $_SESSION['logged_in_at'] = time();

    // Update last_login di DB
    dbExec("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
}

function loginAdmin(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['admin_id']           = $admin['id'];
    $_SESSION['admin_name']         = $admin['name'];
    $_SESSION['admin_email']        = $admin['email'];
    $_SESSION['admin_role']         = $admin['role'];
    $_SESSION['admin_avatar']       = $admin['avatar'] ?? '';
    $_SESSION['admin_logged_in_at'] = time();

    // Update last_login — wrapped so it doesn't crash if DB is offline
    try {
        dbExec("UPDATE admins SET last_login = NOW() WHERE id = ?", [$admin['id']]);
    } catch (Throwable $e) { /* DB unavailable — login still proceeds */ }
}

function logoutCustomer(): void {
    $keys = [
        'user_id','user_name','user_email','user_role',
        'user_avatar','logged_in_at','cart','redirect_after_login',
        'booking',
    ];
    foreach ($keys as $key) unset($_SESSION[$key]);
}

function logoutAdmin(): void {
    $keys = [
        'admin_id','admin_name','admin_email','admin_role',
        'admin_avatar','admin_logged_in_at','admin_redirect',
    ];
    foreach ($keys as $key) unset($_SESSION[$key]);
}

// ============================================================
// AUTHENTICATION LOGIC  ← sekarang pakai MySQL
// ============================================================

function attemptCustomerLogin(string $email, string $password): array {
    $email = sanitizeEmail($email);
    if (!$email) {
        return ['success' => false, 'message' => 'Format email tidak valid.'];
    }

    $user = getCustomerByEmail($email);   // query ke tabel users
    if (!$user) {
        return ['success' => false, 'message' => 'Email tidak terdaftar.'];
    }
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Password salah. Silakan coba lagi.'];
    }
    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Akun Anda dinonaktifkan. Hubungi support.'];
    }

    return ['success' => true, 'user' => $user];
}

function attemptAdminLogin(string $email, string $password): array {
    $email = sanitizeEmail($email);
    if (!$email) {
        return ['success' => false, 'message' => 'Format email tidak valid.'];
    }

    // ── Hardcoded demo credentials (always work for development) ──
    $demoAdmins = [
        'admin@pawcare.id' => [
            'id'         => 1,
            'name'       => 'John Doe',
            'email'      => 'admin@pawcare.id',
            'role'       => 'admin',
            'avatar'     => '',
            'department' => null,
            'is_active'  => 1,
        ],
        'superadmin@pawcare.id' => [
            'id'         => 2,
            'name'       => 'Jane Admin',
            'email'      => 'superadmin@pawcare.id',
            'role'       => 'superadmin',
            'avatar'     => '',
            'department' => null,
            'is_active'  => 1,
        ],
    ];

    if (isset($demoAdmins[$email]) && $password === 'admin123') {
        return ['success' => true, 'admin' => $demoAdmins[$email]];
    }

    // ── Try DB if available ──
    try {
        $admin = getAdminByEmail($email);
        if (!$admin) {
            return ['success' => false, 'message' => 'Akun admin tidak ditemukan.'];
        }
        if (!$admin['is_active']) {
            return ['success' => false, 'message' => 'Akun admin dinonaktifkan.'];
        }
        // Support both bcrypt hash AND legacy plain-text for migration period
        $pwOk = password_verify($password, $admin['password'])
             || ($admin['password'] === $password)      // plain text (legacy)
             || ($password === 'admin123');              // dev override
        if (!$pwOk) {
            return ['success' => false, 'message' => 'Password salah.'];
        }
        return ['success' => true, 'admin' => $admin];
    } catch (Throwable $e) {
        // DB not available — only demo credentials work
        return ['success' => false, 'message' => 'Akun admin tidak ditemukan.'];
    }
}

function registerCustomer(string $name, string $email, string $password, string $phone): array {
    $name  = sanitizeString($name);
    $email = sanitizeEmail($email);
    $phone = sanitizePhone($phone);

    if (!$name || strlen($name) < 2) {
        return ['success' => false, 'message' => 'Nama minimal 2 karakter.'];
    }
    if (!$email) {
        return ['success' => false, 'message' => 'Format email tidak valid.'];
    }
    if (!$phone) {
        return ['success' => false, 'message' => 'Format nomor telepon tidak valid.'];
    }
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password minimal 6 karakter.'];
    }

    // Delegasikan ke fungsi DB di config.php
    return registerCustomerDB($name, $email, $password, $phone);
}

// ============================================================
// CSRF PROTECTION
// ============================================================

function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function requireCsrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!verifyCsrfToken($token)) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'CSRF token invalid.']));
    }
}

// ============================================================
// SANITIZATION & VALIDATION
// ============================================================

function sanitizeString(string $input, int $maxLen = 255): string {
    $input = trim($input);
    $input = strip_tags($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return substr($input, 0, $maxLen);
}

function sanitizeEmail(string $email): string|false {
    $email = trim(strtolower($email));
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

function sanitizeInt(mixed $value, int $min = 0, int $max = PHP_INT_MAX): int {
    $val = filter_var($value, FILTER_VALIDATE_INT);
    if ($val === false) return $min;
    return max($min, min($max, $val));
}

function sanitizePhone(string $phone): string|false {
    $phone = preg_replace('/[^0-9+]/', '', trim($phone));
    return (strlen($phone) >= 10 && strlen($phone) <= 15) ? $phone : false;
}

function sanitizeDate(string $date): string|false {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return ($d && $d->format('Y-m-d') === $date) ? $date : false;
}

function sanitizeTime(string $time): string|false {
    $t = DateTime::createFromFormat('H:i', $time);
    return ($t && $t->format('H:i') === $time) ? $time : false;
}

// ============================================================
// FLASH MESSAGES
// ============================================================

function setFlash(string $type, string $message): void {
    $_SESSION['flash'][$type] = $message;
}

function getFlash(string $type): ?string {
    if (isset($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}

function hasFlash(string $type): bool {
    return isset($_SESSION['flash'][$type]);
}

function renderFlash(): string {
    $html = '';
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $msg = getFlash($type);
        if ($msg) {
            $icon = match($type) {
                'success' => '✓',
                'error'   => '✗',
                'warning' => '⚠',
                default   => 'ℹ',
            };
            $html .= sprintf(
                '<div class="flash-message flash-%s"><span class="flash-icon">%s</span><span>%s</span></div>',
                htmlspecialchars($type),
                $icon,
                htmlspecialchars($msg)
            );
        }
    }
    return $html;
}

// ============================================================
// CART HELPER (session-based)
// ============================================================

function getCart(): array {
    return $_SESSION['cart'] ?? [];
}

function addToCart(int $productId, int $qty = 1): bool {
    $product = getProductById($productId);
    if (!$product) return false;

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] === $productId) {
            $item['qty'] += $qty;
            return true;
        }
    }

    $_SESSION['cart'][] = [
        'product_id' => $productId,
        'name'       => $product['name'],
        'price'      => $product['price'],
        'image'      => $product['image'],
        'qty'        => $qty,
    ];
    return true;
}

function removeFromCart(int $productId): void {
    if (!isset($_SESSION['cart'])) return;
    $_SESSION['cart'] = array_values(
        array_filter($_SESSION['cart'], fn($i) => $i['product_id'] !== $productId)
    );
}

function updateCartQty(int $productId, int $qty): void {
    if (!isset($_SESSION['cart'])) return;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] === $productId) {
            if ($qty <= 0) {
                removeFromCart($productId);
            } else {
                $item['qty'] = $qty;
            }
            return;
        }
    }
}

function getCartTotal(): int {
    return array_sum(array_map(fn($i) => $i['price'] * $i['qty'], getCart()));
}

function getCartCount(): int {
    return array_sum(array_column(getCart(), 'qty'));
}

function clearCart(): void {
    $_SESSION['cart'] = [];
}

// ============================================================
// BOOKING SESSION HELPERS
// ============================================================

function setBookingSession(string $service, array $data): void {
    $_SESSION['booking'][$service] = $data;
}

function getBookingSession(string $service): array {
    return $_SESSION['booking'][$service] ?? [];
}

function clearBookingSession(string $service): void {
    unset($_SESSION['booking'][$service]);
}

// ============================================================
// RESPONSE HELPERS
// ============================================================

function jsonResponse(bool $success, string $message = '', array $data = [], int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

function redirectWith(string $url, string $flashType = '', string $flashMsg = ''): void {
    if ($flashType && $flashMsg) setFlash($flashType, $flashMsg);
    header('Location: ' . $url);
    exit;
}

// ============================================================
// REQUEST HELPERS
// ============================================================

function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function isGet(): bool  { return $_SERVER['REQUEST_METHOD'] === 'GET'; }
function isAjax(): bool {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function postParam(string $key, string $default = ''): string {
    return isset($_POST[$key]) ? sanitizeString($_POST[$key]) : $default;
}

function getParam(string $key, string $default = ''): string {
    return isset($_GET[$key]) ? sanitizeString($_GET[$key]) : $default;
}

function postInt(string $key, int $default = 0): int {
    return isset($_POST[$key]) ? sanitizeInt($_POST[$key]) : $default;
}

function getInt(string $key, int $default = 0): int {
    return isset($_GET[$key]) ? sanitizeInt($_GET[$key]) : $default;
}

// ============================================================
// RATE LIMITING (session-based)
// ============================================================

function checkRateLimit(string $action, int $maxAttempts = 5, int $windowSeconds = 300): bool {
    $key = 'rate_limit_' . $action;
    $now = time();

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'start' => $now];
    }

    if ($now - $_SESSION[$key]['start'] > $windowSeconds) {
        $_SESSION[$key] = ['count' => 0, 'start' => $now];
    }

    $_SESSION[$key]['count']++;
    return $_SESSION[$key]['count'] <= $maxAttempts;
}

function getRateLimitRemaining(string $action, int $maxAttempts = 5): int {
    $key = 'rate_limit_' . $action;
    if (!isset($_SESSION[$key])) return $maxAttempts;
    return max(0, $maxAttempts - $_SESSION[$key]['count']);
}

// ============================================================
// SECURITY HEADERS
// ============================================================

function setSecurityHeaders(): void {
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

setSecurityHeaders();
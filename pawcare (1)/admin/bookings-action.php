<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();

// Support both AJAX (JSON) and form POST (redirect)
$isAjax = isAjax() || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'],'application/json'));

// CSRF check
$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!verifyCsrfToken($token)) {
    if ($isAjax) { jsonResponse(false,'CSRF token invalid.',[]); } 
    else { setFlash('error','Request tidak valid.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
}

$action   = sanitizeString($_POST['action'] ?? 'update_status');
$id       = sanitizeString($_POST['id'] ?? '');
$redirect = sanitizeString($_POST['redirect'] ?? '');

// ── Allowed statuses ──────────────────────────────────────
$allowedStatuses = [
    'pending','confirmed','in_progress','bathing','drying','styling',
    'completed','cancelled','walking','on_trip','checked_in','refunded',
];

// ── UPDATE STATUS ─────────────────────────────────────────
if ($action === 'update_status') {
    $status = sanitizeString($_POST['status'] ?? '');
    if (!$id || !in_array($status, $allowedStatuses)) {
        if ($isAjax) { jsonResponse(false,'Invalid booking ID or status.'); }
        else { setFlash('error','Data tidak valid.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    $bk = dbRow("SELECT * FROM bookings WHERE id=?", [$id]);
    if (!$bk) {
        if ($isAjax) { jsonResponse(false,"Booking $id tidak ditemukan."); }
        else { setFlash('error',"Booking $id tidak ditemukan."); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    dbExec("UPDATE bookings SET status=?, updated_at=NOW() WHERE id=?", [$status, $id]);
    // Auto-set payment when completed
    if ($status === 'completed' && $bk['payment_status'] === 'unpaid') {
        dbExec("UPDATE bookings SET payment_status='paid' WHERE id=?", [$id]);
    }
    if ($isAjax) {
        jsonResponse(true, "Status booking $id diperbarui ke: $status", [
            'booking_id' => $id,
            'new_status' => $status,
        ]);
    }
    setFlash('success', "Booking $id diperbarui → ".ucfirst(str_replace('_',' ',$status)).'.');
}

// ── BULK STATUS UPDATE ────────────────────────────────────
elseif ($action === 'bulk_update') {
    $ids    = $_POST['ids'] ?? [];
    $status = sanitizeString($_POST['status'] ?? '');
    if (empty($ids) || !in_array($status, $allowedStatuses)) {
        if ($isAjax) { jsonResponse(false,'Invalid data.'); }
        else { setFlash('error','Data tidak valid.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    $count = 0;
    foreach ($ids as $bid) {
        $bid = sanitizeString($bid);
        if ($bid) { dbExec("UPDATE bookings SET status=?, updated_at=NOW() WHERE id=?", [$status, $bid]); $count++; }
    }
    if ($isAjax) { jsonResponse(true, "$count bookings diperbarui.", ['count'=>$count]); }
    setFlash('success', "$count bookings diperbarui → ".ucfirst(str_replace('_',' ',$status)).'.');
}

// ── ASSIGN STAFF ──────────────────────────────────────────
elseif ($action === 'assign_staff') {
    $staffId = postInt('staff_id');
    if (!$id || !$staffId) {
        if ($isAjax) { jsonResponse(false,'Invalid data.'); }
        else { setFlash('error','Data tidak valid.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    $bk    = dbRow("SELECT * FROM bookings WHERE id=?", [$id]);
    $staff = dbRow("SELECT * FROM staff WHERE id=?", [$staffId]);
    if (!$bk || !$staff) {
        if ($isAjax) { jsonResponse(false,'Booking atau staff tidak ditemukan.'); }
        else { setFlash('error','Booking atau staff tidak ditemukan.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    dbExec("UPDATE bookings SET staff_id=?, status='confirmed', updated_at=NOW() WHERE id=?", [$staffId, $id]);
    if ($isAjax) {
        jsonResponse(true, "Staff ".htmlspecialchars($staff['name'])." ditugaskan ke booking $id.", [
            'booking_id' => $id,
            'staff_name' => $staff['name'],
        ]);
    }
    setFlash('success', "Staff {$staff['name']} ditugaskan ke booking $id.");
}

// ── CANCEL BOOKING ────────────────────────────────────────
elseif ($action === 'cancel') {
    $reason = sanitizeString($_POST['reason'] ?? 'Dibatalkan oleh admin.');
    if (!$id) {
        if ($isAjax) { jsonResponse(false,'Booking ID tidak valid.'); }
        else { setFlash('error','Booking ID tidak valid.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    $bk = dbRow("SELECT * FROM bookings WHERE id=?", [$id]);
    if (!$bk) {
        if ($isAjax) { jsonResponse(false,"Booking $id tidak ditemukan."); }
        else { setFlash('error',"Booking $id tidak ditemukan."); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    if (in_array($bk['status'], ['completed','cancelled'])) {
        if ($isAjax) { jsonResponse(false,'Booking sudah selesai atau sudah dibatalkan.'); }
        else { setFlash('error','Booking sudah selesai atau sudah dibatalkan.'); }
    } else {
        dbExec("UPDATE bookings SET status='cancelled', updated_at=NOW() WHERE id=?", [$id]);
        if ($isAjax) { jsonResponse(true, "Booking $id dibatalkan.", ['booking_id'=>$id, 'new_status'=>'cancelled']); }
        setFlash('success', "Booking $id berhasil dibatalkan.");
    }
}

// ── CONFIRM PAYMENT ───────────────────────────────────────
elseif ($action === 'confirm_payment') {
    if (!$id) {
        if ($isAjax) { jsonResponse(false,'Booking ID tidak valid.'); }
        else { setFlash('error','Booking ID tidak valid.'); header('Location:'.APP_URL.'/admin/dashboard.php'); exit; }
    }
    dbExec("UPDATE bookings SET payment_status='paid', updated_at=NOW() WHERE id=?", [$id]);
    if ($isAjax) { jsonResponse(true, "Pembayaran booking $id dikonfirmasi.", ['booking_id'=>$id]); }
    setFlash('success', "Pembayaran booking $id dikonfirmasi.");
}

// ── UNKNOWN ACTION ────────────────────────────────────────
else {
    if ($isAjax) { jsonResponse(false,'Action tidak dikenal.'); }
    setFlash('error','Action tidak dikenal.');
}

// ── Redirect for non-AJAX ─────────────────────────────────
if (!$isAjax) {
    if ($redirect) {
        header('Location:'.$redirect);
    } else {
        // Auto-detect redirect from booking's service_type
        $bk  = dbRow("SELECT service_type FROM bookings WHERE id=?", [$id]);
        $svc = $bk['service_type'] ?? 'grooming';
        header('Location:'.APP_URL.'/admin/dashboard.php?service='.$svc.'&tab=orders');
    }
    exit;
}
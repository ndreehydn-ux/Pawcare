<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';

$isAdmin = isAdminLoggedIn();

if ($isAdmin) {
    logoutAdmin();
    setcookie('pawcare_remember', '', time() - 3600, '/');
    setFlash('success', 'Anda telah berhasil logout dari Admin Panel.');
    header('Location: ' . APP_URL . '/admin/login.php');
} else {
    logoutCustomer();
    setcookie('pawcare_remember', '', time() - 3600, '/');
    setFlash('success', 'Anda telah berhasil logout. Sampai jumpa! 🐾');
    header('Location: ' . APP_URL . '/auth/login.php');
}
exit;
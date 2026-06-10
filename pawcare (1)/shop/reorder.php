<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/middleware.php';
requireCustomerAuth();

$user = getCurrentCustomer();
if (!$user) { jsonResponse(false, 'Unauthorized.', [], 401); }

requireCsrf();

$orderId = sanitizeString($_POST['order_id'] ?? '');
if (!$orderId) { jsonResponse(false, 'Order ID tidak valid.'); }

$order = dbRow("SELECT id FROM shop_orders WHERE id = ? AND user_id = ?", [$orderId, (int)$user['id']]);
if (!$order) { jsonResponse(false, 'Pesanan tidak ditemukan.'); }

$items = dbRows("SELECT product_id, qty FROM shop_order_items WHERE order_id = ?", [$orderId]);
if (empty($items)) { jsonResponse(false, 'Tidak ada produk dalam pesanan ini.'); }

$added = 0;
foreach ($items as $item) {
    if (addToCart((int)$item['product_id'], (int)$item['qty'])) $added++;
}

jsonResponse($added > 0, $added > 0 ? "$added produk ditambahkan ke keranjang." : 'Produk tidak tersedia.', ['count' => getCartCount()]);
<?php
/**
 * Returns the current customer live cart count and unread notification count as JSON.
 * Used for real-time badge polling in the topbar.
 */
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (session_status() === PHP_SESSION_NONE) session_start();

$user = $_SESSION['user'] ?? null;
if (!$user || strtolower($user['user_type'] ?? '') !== 'customer') {
    echo json_encode(['success' => false]);
    exit;
}

$customerId = (int)$user['id'];

// Cart count
$cartCount = 0;
try {
    $cartCount = (int)(fetch_one($pdo, 'SELECT COUNT(*) as c FROM cart_items WHERE customer_id = ?', [$customerId])['c'] ?? 0);
} catch (Throwable $e) {
    $cartCount = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
}

// Unread notification count (excludes chat notifications)
$notifCount = 0;
try {
    $notifCount = (int)(fetch_one($pdo, "SELECT COUNT(*) as c FROM customer_notifications WHERE customer_id = ? AND title != 'Support Reply' AND is_read = 0", [$customerId])['c'] ?? 0);
} catch (Throwable $e) {}

echo json_encode([
    'success'     => true,
    'cart_count'  => $cartCount,
    'notif_count' => $notifCount,
]);

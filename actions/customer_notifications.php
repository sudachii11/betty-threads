<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = current_user();
$userId = (int)($user['id'] ?? 0);
$isCustomer = ($user['user_type'] ?? '') === 'customer';

try {
    if ($isCustomer) {
        // Fetch recent notifications for this customer
        $notifications = fetch_all(
            $pdo,
            "SELECT * FROM customer_notifications WHERE customer_id = ? AND title != 'Support Reply' ORDER BY created_at DESC LIMIT 20",
            [$userId]
        );
        
        $unreadCount = fetch_one(
            $pdo,
            "SELECT COUNT(*) as total FROM customer_notifications WHERE customer_id = ? AND title != 'Support Reply' AND is_read = 0",
            [$userId]
        )['total'] ?? 0;

        echo json_encode([
            'success' => true,
            'is_customer' => true,
            'count' => (int)$unreadCount,
            'data' => $notifications
        ]);
    } else {
        // Fallback to stock notifications for admin/staff
        // I'll check if actions/notifications.php exists to see what it returns
        // but for now let's just proxy or implement it here if needed
        require 'notifications.php';
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

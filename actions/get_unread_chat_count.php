<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

if (session_status() === PHP_SESSION_NONE) session_start();

$user = current_user();
if (!$user) {
    echo json_encode(['success' => false, 'unread_count' => 0]);
    exit;
}

$userType = $user['user_type'] ?? '';
$userId = (int)($user['id'] ?? 0);
$unreadCount = 0;

try {
    if ($userType === 'customer') {
        $unreadCount = (int)(fetch_one($pdo, "SELECT COUNT(*) as total FROM chat_messages WHERE receiver_id = ? AND is_read = 0", [$userId])['total'] ?? 0);
    } else if (in_array($userType, ['admin', 'staff'])) {
        $unreadCount = (int)(fetch_one($pdo, "SELECT COUNT(DISTINCT sender_id) as total FROM chat_messages WHERE (receiver_id IS NULL OR receiver_id = ?) AND is_read = 0", [$userId])['total'] ?? 0);
    }

    echo json_encode([
        'success' => true,
        'user_type' => $userType,
        'unread_count' => $unreadCount
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'unread_count' => 0, 'error' => $e->getMessage()]);
}

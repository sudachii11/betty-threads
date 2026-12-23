<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    header('Content-Type: application/json');
}

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $userType = $_SESSION['user']['user_type'] ?? ($_SESSION['user_type'] ?? '');

    if (!in_array($userType, ['admin', 'staff'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized access.'
        ]);
        exit;
    }

    $stockAlertsEnabled = is_system_setting_enabled($pdo, 'stock_alerts', true);

    if ($stockAlertsEnabled) {
        // Trigger live check & dispatch email + system_notifications DB insert if needed
        // (The resulting stock_alert rows are already returned via system_notifications below)
        if (function_exists('check_and_notify_stock_alerts')) {
            try {
                check_and_notify_stock_alerts($pdo);
            } catch (Throwable $e) {}
        }
    }

    $systemNotifications = [];
    $sysUnreadCount = 0;
    if (in_array($userType, ['admin', 'staff'])) {
        if ($userType === 'staff') {
            $sysStmt = $pdo->prepare("
                SELECT * FROM system_notifications 
                WHERE (target_role = 'staff' OR target_role = 'all')
                  AND title != 'New Payment Verification'
                  AND title != 'New Support Message'
                ORDER BY created_at DESC LIMIT 30
            ");
            $sysStmt->execute();

            $countStmt = $pdo->prepare("
                SELECT COUNT(*) FROM system_notifications 
                WHERE (target_role = 'staff' OR target_role = 'all')
                  AND title != 'New Payment Verification'
                  AND title != 'New Support Message'
                  AND is_read = 0
            ");
            $countStmt->execute();
        } else {
            $sysStmt = $pdo->prepare("
                SELECT * FROM system_notifications 
                WHERE (target_role = ? OR target_role = 'all')
                  AND title != 'New Support Message'
                ORDER BY created_at DESC LIMIT 30
            ");
            $sysStmt->execute([$userType]);

            $countStmt = $pdo->prepare("
                SELECT COUNT(*) FROM system_notifications 
                WHERE (target_role = ? OR target_role = 'all')
                  AND title != 'New Support Message'
                  AND is_read = 0
            ");
            $countStmt->execute([$userType]);
        }
        $systemNotifications = $sysStmt->fetchAll(PDO::FETCH_ASSOC);
        $sysUnreadCount = (int)$countStmt->fetchColumn();
    }

    // Format all notifications into a unified structure
    $allNotifications = [];

    // Add System Notifications (DB-stored, includes stock_alert records)
    foreach ($systemNotifications as $sys) {
        $allNotifications[] = [
            'is_system' => true,
            'sys_id'    => $sys['id'],
            'title'     => $sys['title'],
            'message'   => $sys['message'],
            'type'      => $sys['type'],
            'related_id'=> $sys['related_id'],
            'is_read'   => $sys['is_read'],
            'created_at'=> $sys['created_at']
        ];
    }

    echo json_encode([
        'success' => true,
        'count' => $sysUnreadCount,
        'sys_unread_count' => $sysUnreadCount,
        'data' => $allNotifications,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'count' => 0,
        'data' => [],
        'message' => 'Failed to load notifications.'
    ]);
}
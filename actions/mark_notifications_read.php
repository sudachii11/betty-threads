<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userType = $_SESSION['user_type'] ?? '';
$userId = (int)($_SESSION['user']['id'] ?? 0);

try {
    if ($userType === 'customer') {
        $pdo->prepare("UPDATE customer_notifications SET is_read = 1 WHERE customer_id = ? AND title != 'Support Reply' AND is_read = 0")->execute([$userId]);
    } else if ($userType === 'staff') {
        $pdo->prepare("UPDATE system_notifications SET is_read = 1 WHERE (target_role = 'staff' OR target_role = 'all') AND title != 'New Payment Verification' AND title != 'New Support Message' AND is_read = 0")->execute();
    } else if ($userType === 'admin') {
        $pdo->prepare("UPDATE system_notifications SET is_read = 1 WHERE (target_role = 'admin' OR target_role = 'all') AND title != 'New Support Message' AND is_read = 0")->execute();
    }
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

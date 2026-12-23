<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$user['id'];
$otherId = null;

if ($user['user_type'] === 'admin' || $user['user_type'] === 'staff') {
    $otherId = (int)($_GET['customer_id'] ?? 0);
    if (!$otherId) {
        echo json_encode(['status' => 'error', 'message' => 'Customer ID required']);
        exit;
    }
} else {
    // For customers, otherId is conceptually the support team (null or admin ID)
    // We fetch all messages where sender is customer OR receiver is customer
}

try {
    if ($user['user_type'] === 'customer') {
        $stmt = $pdo->prepare("
            SELECT * FROM chat_messages 
            WHERE sender_id = ? OR receiver_id = ? 
            ORDER BY created_at ASC
        ");
        $stmt->execute([$userId, $userId]);
        
        // Mark as read where receiver is this user
        $update = $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0");
        $update->execute([$userId]);
    } else {
        $stmt = $pdo->prepare("
            SELECT * FROM chat_messages 
            WHERE (sender_id = ? AND receiver_id = ?) 
               OR (sender_id = ? AND (receiver_id = ? OR receiver_id IS NULL))
            ORDER BY created_at ASC
        ");
        $stmt->execute([$userId, $otherId, $otherId, $userId]);
        
        // Mark as read where sender was customer
        $update = $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND (receiver_id = ? OR receiver_id IS NULL) AND is_read = 0");
        $update->execute([$otherId, $userId]);
    }

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'messages' => $messages]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}

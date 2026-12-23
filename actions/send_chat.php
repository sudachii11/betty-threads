<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!headers_sent()) {
    header('Content-Type: application/json');
}

$user = current_user();
if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}

$message = trim($_POST['message'] ?? '');
if (!$message) {
    echo json_encode(['status' => 'error', 'message' => 'Message is empty']);
    exit;
}

$senderId = (int)$user['id'];
$receiverId = null; // Default to admin for customers

// If staff/admin sends a message, they need a receiver_id
if ($user['user_type'] === 'admin' || $user['user_type'] === 'staff') {
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    if (!$receiverId) {
        echo json_encode(['status' => 'error', 'message' => 'Receiver ID required for staff']);
        exit;
    }
}

try {
    $stmt = $pdo->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$senderId, $receiverId, $message]);
    
    // Notifications
    if ($user['user_type'] === 'customer') {
        // Chat messages are tracked via chat icon badge (chat_messages table) to prevent duplicate bell notifications.
        // Notify Admins via email
        send_admin_notification_email(
            "New Support Inquiry",
            "A new support message was received from " . $user['full_name'] . ".",
            [
                'Customer' => $user['full_name'],
                'Message' => $message
            ],
            'Normal',
            'View Inbox',
            '../admin_inbox.php'
        );
        
    } else {
        // Chat replies are tracked via customer chat icon badge to prevent duplicate bell notifications.
        if ($receiverId) {
            // Notify Customer via email
            $custStmt = $pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
            $custStmt->execute([$receiverId]);
            $customerInfo = $custStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($customerInfo && $customerInfo['email']) {
                $body = "<p>Hi " . e($customerInfo['full_name']) . ",</p>
                         <p>Betty Threads Support has replied to your inquiry:</p>
                         <blockquote style='border-left: 4px solid #e2e8f0; padding-left: 1rem; margin-top: 1rem; color: #475569;'>
                            " . nl2br(e($message)) . "
                         </blockquote>
                         <p>Please log in to your account to view the full conversation and reply.</p>";
                send_customer_email($customerInfo['email'], "New Reply from Betty Threads Support", $body);
            }
        }
    }

    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}

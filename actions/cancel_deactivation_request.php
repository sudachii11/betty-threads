<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$user = current_user();
$userId = (int)($user['id'] ?? 0);

if (($user['user_type'] ?? '') !== 'customer') {
    redirect_with_message('customer_settings.php', 'Access denied.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('customer_settings.php', 'Invalid request.', 'error');
}

try {
    $requestId = (int)($_POST['request_id'] ?? 0);

    if (!$requestId) {
        redirect_with_message('customer_settings.php', 'Invalid request ID.', 'error');
    }

    // Ensure the request belongs to this customer and is still pending
    $existing = fetch_one(
        $pdo,
        "SELECT id FROM account_deactivation_requests WHERE id = ? AND customer_id = ? AND status = 'pending' LIMIT 1",
        [$requestId, $userId]
    );

    if (!$existing) {
        redirect_with_message('customer_settings.php', 'No cancellable request found.', 'error');
    }

    $stmt = $pdo->prepare("DELETE FROM account_deactivation_requests WHERE id = ? AND customer_id = ?");
    $stmt->execute([$requestId, $userId]);

    log_activity(
        $pdo,
        'Deactivation Request Cancelled',
        "Customer #$userId ({$user['full_name']}) cancelled their account deactivation request.",
        'person'
    );

    redirect_with_message('customer_settings.php', 'Your deactivation request has been cancelled.');

} catch (Throwable $e) {
    redirect_with_message('customer_settings.php', 'Error cancelling request: ' . $e->getMessage(), 'error');
}

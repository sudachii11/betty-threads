<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

// Admin only
if (strtolower((string)($_SESSION['user']['user_type'] ?? '')) !== 'admin') {
    redirect_with_message('accounts.php', 'Access denied. Admin only.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('accounts.php', 'Invalid request method.', 'error');
}

$requestId  = (int)($_POST['request_id'] ?? 0);
$action     = $_POST['action'] ?? ''; // 'approve' or 'reject'
$adminId    = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);

if (!$requestId || !in_array($action, ['approve', 'reject'], true)) {
    redirect_with_message('accounts.php', 'Invalid parameters.', 'error');
}

try {
    // Fetch the request
    $request = fetch_one(
        $pdo,
        "SELECT r.*, u.full_name, u.email FROM account_deactivation_requests r 
         JOIN users u ON u.id = r.customer_id
         WHERE r.id = ? AND r.status = 'pending' LIMIT 1",
        [$requestId]
    );

    if (!$request) {
        redirect_with_message('accounts.php', 'Request not found or already handled.', 'error');
    }

    $customerId   = (int)$request['customer_id'];
    $customerName = $request['full_name'];

    if ($action === 'approve') {
        // Deactivate the account
        $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
        $stmt->execute([$customerId]);

        // Mark request as approved
        $stmt = $pdo->prepare("
            UPDATE account_deactivation_requests 
            SET status = 'approved', reviewed_at = NOW(), reviewed_by = ?
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $requestId]);

        // Notify the customer
        add_notification(
            $pdo,
            $customerId,
            'Account Deactivated',
            'Your account deactivation request has been approved. Your account is now deactivated. Contact us if you wish to reactivate.',
            'system'
        );

        log_activity(
            $pdo,
            'Account Deactivated by Request',
            "Admin approved deactivation request for customer $customerName (#$customerId).",
            'person_off'
        );

        redirect_with_message('accounts.php', "Account for $customerName has been deactivated.");

    } else {
        // Reject the request
        $stmt = $pdo->prepare("
            UPDATE account_deactivation_requests 
            SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ?
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $requestId]);

        // Notify the customer of rejection
        add_notification(
            $pdo,
            $customerId,
            'Deactivation Request Declined',
            'Your account deactivation request has been reviewed and declined by the admin. Your account remains active.',
            'system'
        );

        log_activity(
            $pdo,
            'Deactivation Request Rejected',
            "Admin rejected deactivation request for customer $customerName (#$customerId).",
            'person'
        );

        redirect_with_message('accounts.php', "Deactivation request for $customerName has been rejected.");
    }

} catch (Throwable $e) {
    redirect_with_message('accounts.php', 'Error handling request: ' . $e->getMessage(), 'error');
}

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

$reason = trim($_POST['reason'] ?? '');

try {
    // Check for existing pending request
    $existing = fetch_one(
        $pdo,
        "SELECT id FROM account_deactivation_requests WHERE customer_id = ? AND status = 'pending' LIMIT 1",
        [$userId]
    );

    if ($existing) {
        redirect_with_message('customer_settings.php', 'You already have a pending deactivation request. Please wait for admin review.', 'error');
    }

    // Insert the request
    $stmt = $pdo->prepare("
        INSERT INTO account_deactivation_requests (customer_id, reason, status, requested_at)
        VALUES (?, ?, 'pending', NOW())
    ");
    $stmt->execute([$userId, $reason ?: null]);

    // Notify admin via system notification
    $customerName = $user['full_name'] ?? 'A customer';
    add_system_notification(
        $pdo,
        'admin',
        'Account Deactivation Request',
        "$customerName has submitted a request to deactivate their account." . ($reason ? " Reason: $reason" : ''),
        'account',
        (string)$userId
    );

    log_activity(
        $pdo,
        'Deactivation Request',
        "Customer #$userId ({$user['full_name']}) submitted an account deactivation request.",
        'person_off'
    );

    redirect_with_message('customer_settings.php', 'Your deactivation request has been submitted. The admin will review it shortly.');

} catch (Throwable $e) {
    redirect_with_message('customer_settings.php', 'Error submitting request: ' . $e->getMessage(), 'error');
}

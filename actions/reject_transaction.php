<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);

if (($_SESSION['user_type'] ?? '') !== 'admin') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
    redirect_with_message('transactions.php', 'Access denied.', 'error');
}

$id = (int)($_POST['id'] ?? 0);
$reason = trim($_POST['reason'] ?? 'No reason provided.');

$txn = fetch_one($pdo, 'SELECT * FROM transactions WHERE id = ?', [$id]);

if (!$txn) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Transaction not found.']);
        exit;
    }
    redirect_with_message('transactions.php', 'Transaction not found.', 'error');
}

try {
    $pdo->beginTransaction();

    // Update transaction status and reason
    $pdo->prepare("UPDATE transactions SET status = 'Rejected', rejection_reason = ? WHERE id = ?")->execute([$reason, $id]);

    // Optional: If you want to update the associated sale status too
    if (!empty($txn['sale_id'])) {
        // Fetch the sale_code first to update all items in that order
        $sale = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
        if ($sale) {
            $pdo->prepare("UPDATE sales SET status = 'Rejected' WHERE sale_code = ?")->execute([$sale['sale_code']]);
        }
    }

    log_activity($pdo, 'Transaction Rejected', 'Reference ' . $txn['reference_no'] . ' was rejected by admin.', 'rejected');

    // Notify Customer
    if (!empty($sale)) {
        add_notification(
            $pdo, 
            (int)$txn['customer_id'], 
            'Payment Rejected', 
            "Your payment for order #{$sale['sale_code']} was rejected. Reason: {$reason}", 
            'payment',
            $sale['sale_code']
        );
    }

    // Auto-ban if 3 or more rejections
    $rejectCount = fetch_one($pdo, "SELECT COUNT(*) as count FROM transactions WHERE customer_id = ? AND status = 'Rejected'", [$txn['customer_id']])['count'] ?? 0;
    
    $isBanned = false;
    if ($rejectCount >= 3) {
        $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?")->execute([$txn['customer_id']]);
        log_activity($pdo, 'Customer Auto-Banned', "Customer ID {$txn['customer_id']} was automatically archived after hitting 3 rejected transactions.", 'admin');
        add_system_notification($pdo, 'admin', 'Customer Flagged as Scammer', "Customer ID {$txn['customer_id']} reached 3 rejected transactions and was automatically archived.", 'system', $txn['customer_id']);
        $isBanned = true;
    }

    $pdo->commit();

    $msg = 'Transaction rejected successfully.';
    if ($isBanned) {
        $msg .= ' The customer has hit 3 rejections and was automatically archived.';
    }
    
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $msg]);
        exit;
    }

    redirect_with_message('transactions.php', $msg);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message('transactions.php', 'Error: ' . $e->getMessage(), 'error');
}

<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || isset($_POST['ajax']);

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
    redirect_with_message('login.php?type_tab=customer', 'Access denied.', 'error');
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
$txnId  = (int)($_POST['txn_id'] ?? 0);

if (!$txnId) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }
    redirect_with_message('customer_order.php', 'Invalid request.', 'error');
}

// Security: must belong to this customer and be in Ready state
$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ? AND customer_id = ?", [$txnId, $userId]);
if (!$txn) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }
    redirect_with_message('customer_order.php', 'Order not found.', 'error');
}
if ($txn['fulfillment_status'] !== 'Ready') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Order is not ready to be confirmed yet.']);
        exit;
    }
    redirect_with_message('customer_order.php', 'Order is not ready to be confirmed yet.', 'error');
}

try {
    $pdo->beginTransaction();

    $pdo->prepare("UPDATE transactions SET fulfillment_status = 'Completed' WHERE id = ?")
        ->execute([$txnId]);

    // Also update sale items to Completed
    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    if ($saleInfo) {
        $pdo->prepare("UPDATE sales SET status = 'Completed' WHERE sale_code = ?")
            ->execute([$saleInfo['sale_code']]);
    }

    log_activity($pdo, 'Order Received', "Customer confirmed receipt of order #{$txnId}.", 'orders');

    if ($saleInfo) {
        add_system_notification(
            $pdo,
            'all',
            'Order Completed',
            "Customer has confirmed receipt of Order {$saleInfo['sale_code']}.",
            'order',
            $saleInfo['sale_code']
        );
    }

    $pdo->commit();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Thank you! Your order has been marked as received.',
            'txn_id' => $txnId
        ]);
        exit;
    }
    redirect_with_message('customer_order.php', 'Thank you! Your order has been marked as received.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message('customer_order.php', 'Error: ' . $e->getMessage(), 'error');
}

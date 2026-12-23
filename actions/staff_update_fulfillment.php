<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
    redirect_with_message('login.php', 'Access denied.', 'error');
}

$txnId = (int)($_POST['txn_id'] ?? 0);
$action = trim($_POST['action'] ?? '');

if (!$txnId || !in_array($action, ['mark_preparing', 'mark_ready'], true)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }
    redirect_with_message('staff_pickup_delivery.php', 'Invalid request.', 'error');
}

$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$txnId]);
if (!$txn) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }
    redirect_with_message('staff_pickup_delivery.php', 'Order not found.', 'error');
}

try {
    $pdo->beginTransaction();

    if ($action === 'mark_preparing') {
        $pdo->prepare("UPDATE transactions SET fulfillment_status = 'Preparing' WHERE id = ?")
            ->execute([$txnId]);
        $msg = 'Order marked as Preparing.';
        $logMsg = "Order #{$txn['id']} is now being prepared.";
    } elseif ($action === 'mark_ready') {
        // 'Ready for Pickup' or 'Out for Delivery'
        $pdo->prepare("UPDATE transactions SET fulfillment_status = 'Ready' WHERE id = ?")
            ->execute([$txnId]);
        $label = ($txn['shipping_method'] === 'delivery') ? 'Out for Delivery' : 'Ready for Pick-up';
        $msg = "Order marked as: $label.";
        $logMsg = "Order #{$txn['id']} status: $label.";
    }

    log_activity($pdo, 'Order Status Updated', $logMsg, 'orders');

    // Notify Customer
    $sale = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    $saleCode = $sale ? $sale['sale_code'] : '#' . $txnId;

    if ($action === 'mark_preparing') {
        add_notification($pdo, (int)$txn['customer_id'], 'Order Preparing', "Your order #{$saleCode} is now being prepared by our team!", 'order', $saleCode);
    } else {
        $notifMsg = ($txn['shipping_method'] === 'delivery') 
            ? "Your order #{$saleCode} is out for delivery! Please be ready to receive it." 
            : "Your order #{$saleCode} is ready for pick-up! You can visit our store to claim it.";
        add_notification($pdo, (int)$txn['customer_id'], 'Order Ready!', $notifMsg, 'order', $saleCode);
    }

    $pdo->commit();

    if ($isAjax) {
        $counts = [
            'Verified'  => 0,
            'Preparing' => 0,
            'Ready'     => 0,
            'Completed' => 0,
        ];
        $allOrders = fetch_all($pdo, "SELECT fulfillment_status FROM transactions WHERE status = 'Verified' AND customer_id IS NOT NULL");
        foreach ($allOrders as $ao) {
            $fsKey = $ao['fulfillment_status'] ?? 'Verified';
            if (isset($counts[$fsKey])) $counts[$fsKey]++;
        }

        $newFulfillment = ($action === 'mark_preparing') ? 'Preparing' : 'Ready';
        $isDelivery = ($txn['shipping_method'] === 'delivery');
        $newStatusLabel = match($newFulfillment) {
            'Verified'  => 'To Prepare',
            'Preparing' => 'Preparing',
            'Ready'     => $isDelivery ? 'Out for Delivery' : 'Ready for Pick-up',
            'Completed' => 'Received',
            default     => $newFulfillment
        };
        $newStatusClass = match($newFulfillment) {
            'Verified'  => 'bg-blue-100 text-blue-700',
            'Preparing' => 'bg-amber-100 text-amber-700',
            'Ready'     => 'bg-violet-100 text-violet-700',
            'Completed' => 'bg-emerald-100 text-emerald-700',
            default     => 'bg-slate-100 text-slate-600'
        };

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $msg,
            'txn_id' => $txnId,
            'fulfillment_status' => $newFulfillment,
            'status_label' => $newStatusLabel,
            'status_class' => $newStatusClass,
            'shipping_method' => $txn['shipping_method'],
            'counts' => $counts
        ]);
        exit;
    }

    redirect_with_message('staff_pickup_delivery.php', $msg);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message('staff_pickup_delivery.php', 'Error: ' . $e->getMessage(), 'error');
}

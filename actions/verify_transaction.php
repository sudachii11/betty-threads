<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_GET['ajax']);

$id = (int)($_GET['id'] ?? 0);

$txn = fetch_one($pdo, 'SELECT * FROM transactions WHERE id = ?', [$id]);
if (!$txn) {
    if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Transaction not found.']); exit; }
    redirect_with_message('transactions.php', 'Transaction not found.', 'error');
}

if ($txn['status'] === 'Verified') {
    if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Transaction is already verified.']); exit; }
    redirect_with_message('transactions.php', 'Transaction is already verified.', 'info');
}

try {
    $pdo->beginTransaction();

    // 1. Get the sale_code associated with this transaction
    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    if (!$saleInfo) {
        throw new Exception("Sale record not found for this transaction.");
    }
    
    $saleCode = $saleInfo['sale_code'];

    // 2. Get all items in this order
    $items = fetch_all($pdo, "SELECT product_id, quantity FROM sales WHERE sale_code = ?", [$saleCode]);

    // 3. CRITICAL CHECK: Verify we still have enough stock before deducting
    foreach ($items as $item) {
        $product = fetch_one($pdo, "SELECT name, stock_quantity FROM products WHERE id = ? FOR UPDATE", [$item['product_id']]);
        if (!$product) {
            throw new Exception("Product ID {$item['product_id']} no longer exists.");
        }
        if ((int)$product['stock_quantity'] < (int)$item['quantity']) {
            throw new Exception("Insufficient stock for '{$product['name']}'. Another customer may have already purchased this item. Please reject this transaction.");
        }
    }

    // 4. Update Transaction status
    $pdo->prepare("UPDATE transactions SET status = 'Verified' WHERE id = ?")->execute([$id]);

    // 5. Deduct stock and update sales status
    foreach ($items as $item) {
        $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")
            ->execute([(int)$item['quantity'], (int)$item['product_id']]);
        
        $pdo->prepare("UPDATE sales SET status = 'Completed' WHERE sale_code = ? AND product_id = ?")
            ->execute([$saleCode, (int)$item['product_id']]);
    }

    log_activity($pdo, 'Transaction Verified', 'Reference ' . $txn['reference_no'] . ' was marked verified and stock was deducted.', 'verified');

    // 6. Notify Customer
    add_notification(
        $pdo, 
        (int)$txn['customer_id'], 
        'Payment Verified!', 
        "Your payment for order #{$saleCode} has been verified. We're now preparing your items!", 
        'payment',
        $saleCode
    );

    // Notify Staff and Admin to prepare order
    add_system_notification(
        $pdo,
        'all',
        'Order Preparation Required',
        "Payment for Order {$saleCode} has been verified. Please start preparing the order.",
        'order',
        $saleCode
    );

    $pdo->commit();

    // 7. Check if any deducted items hit Out of Stock or Critical, and dispatch email & system alerts
    if (function_exists('check_and_notify_stock_alerts')) {
        foreach ($items as $item) {
            try {
                check_and_notify_stock_alerts($pdo, (int)$item['product_id']);
            } catch (Throwable $e) {}
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Transaction verified successfully and stock updated.']);
        exit;
    }
    redirect_with_message('transactions.php', 'Transaction verified successfully and stock updated.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Verification Failed: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message('transactions.php', 'Verification Failed: ' . $e->getMessage(), 'error');
}

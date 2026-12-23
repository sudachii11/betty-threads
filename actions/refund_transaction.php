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
    redirect_with_message('login.php', 'Access denied.', 'error');
}

$id = (int)($_POST['id'] ?? 0);
$referenceNo = trim($_POST['reference_no'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if (!$id) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Transaction ID is required.']);
        exit;
    }
    redirect_with_message('transactions.php', 'Transaction ID is required.', 'error');
}

$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$id]);
if (!$txn) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Transaction not found.']);
        exit;
    }
    redirect_with_message('transactions.php', 'Transaction not found.', 'error');
}

// Handle Refund Receipt Upload
$refundProofPath = $txn['refund_proof_path'] ?? '';
if (isset($_FILES['refund_receipt']) && $_FILES['refund_receipt']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../uploads/refunds/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $ext = pathinfo($_FILES['refund_receipt']['name'], PATHINFO_EXTENSION);
    $fileName = 'refund_' . $id . '_' . time() . '.' . $ext;
    $targetFile = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['refund_receipt']['tmp_name'], $targetFile)) {
        $refundProofPath = 'uploads/refunds/' . $fileName;
    }
}

try {
    $pdo->beginTransaction();

    $oldStatus = $txn['status'];
    $reason = "Refunded by Admin. Receipt uploaded.";

    // 1. Update Transaction - Set status to Refunded and store proof
    $pdo->prepare("UPDATE transactions SET status = 'Refunded', rejection_reason = ?, refund_proof_path = ? WHERE id = ?")
        ->execute([$reason, $refundProofPath, $id]);

    // 2. Handle associated Sales items and Stock restoration
    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    $saleCode = $saleInfo['sale_code'] ?? 'N/A'; // Safe fallback — prevents undefined variable

    if ($saleInfo) {
        // Only restore stock if explicitly requested (non-damaged return).
        // For damaged item returns, stock stays deducted — damaged items go to
        // damaged_inventory, not back onto the shelf.
        $restoreStock = (int)($_POST['restore_stock'] ?? 0);
        $items = fetch_all($pdo, "SELECT product_id, quantity, status FROM sales WHERE sale_code = ?", [$saleCode]);

        // Stock was deducted if the transaction was previously Verified/Refund Requested,
        // or if sales items were marked Completed.
        $wasStockDeducted = in_array($oldStatus, ['Verified', 'Refund Requested', 'Completed'], true);
        if (!$wasStockDeducted) {
            foreach ($items as $item) {
                if (($item['status'] ?? '') === 'Completed') {
                    $wasStockDeducted = true;
                    break;
                }
            }
        }

        if ($restoreStock === 1) {
            if ($wasStockDeducted) {
                foreach ($items as $item) {
                    $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?")
                        ->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
                log_activity($pdo, 'Stock Restored', "Stock restored for Order #{$saleCode} after non-damaged return.", 'info');
            } else {
                log_activity($pdo, 'Stock Not Restored', "Order #{$saleCode} was pending verification (stock had not yet been deducted), so inventory was untouched.", 'info');
            }
        }

        $pdo->prepare("UPDATE sales SET status = 'Refunded' WHERE sale_code = ?")
            ->execute([$saleCode]);
    }

    log_activity($pdo, 'Payment Refunded', "Transaction #$id (Order #$saleCode) was refunded. Receipt: $refundProofPath", 'payments');

    // Notify Customer — skip for Walk-in/guest orders where customer_id is 0 or null
    $customerId = (int)($txn['customer_id'] ?? 0);
    if ($customerId > 0 && $saleInfo) {
        add_notification(
            $pdo,
            $customerId,
            'Order Refunded',
            "Your order #{$saleInfo['sale_code']} has been cancelled and a refund of " . money($txn['amount']) . " has been issued via GCash.",
            'refund',
            $saleInfo['sale_code']
        );
    }

    $pdo->commit();

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Transaction marked as Refunded and order cancelled.'
        ]);
        exit;
    }

    redirect_with_message('transactions.php', 'Transaction marked as Refunded and order cancelled.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message('transactions.php', 'Error: ' . $e->getMessage(), 'error');
}

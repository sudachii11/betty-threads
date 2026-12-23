<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

if (($_SESSION['user_type'] ?? '') !== 'admin') {
    redirect_with_message('login.php', 'Access denied.', 'error');
}

$id = (int)($_POST['id'] ?? 0);
$referenceNo = trim($_POST['reference_no'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if (!$id || !$referenceNo) {
    redirect_with_message('transactions.php', 'Transaction ID and Refund Reference are required.', 'error');
}

$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$id]);
if (!$txn) {
    redirect_with_message('transactions.php', 'Transaction not found.', 'error');
}

$proofPaths = [];
if (!empty($_FILES['proof']['name'][0])) {
    $uploadDir = '../uploads/refund_proofs/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    foreach ($_FILES['proof']['name'] as $i => $originalName) {
        if ($_FILES['proof']['error'][$i] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $newFileName = 'refund_' . time() . '_' . $i . '_' . mt_rand(1000, 9999) . '.' . $ext;
            
            if (move_uploaded_file($_FILES['proof']['tmp_name'][$i], $uploadDir . $newFileName)) {
                $proofPaths[] = 'uploads/refund_proofs/' . $newFileName;
            }
        }
    }
}

if (empty($proofPaths)) {
    redirect_with_message('transactions.php', 'Failed to upload refund proof.', 'error');
}

$proofPathString = implode(',', $proofPaths);

try {
    $pdo->beginTransaction();

    // 1. Update Transaction
    $pdo->prepare("UPDATE transactions SET status = 'Refunded', refund_proof_path = ?, refund_reference_no = ?, rejection_reason = ? WHERE id = ?")
        ->execute([$proofPathString, $referenceNo, $reason, $id]);

    // 2. Cancel associated Sales items
    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    if ($saleInfo) {
        $pdo->prepare("UPDATE sales SET status = 'Cancelled' WHERE sale_code = ?")
            ->execute([$saleInfo['sale_code']]);
    }

    log_activity($pdo, 'Payment Refunded', "Transaction #$id was refunded. Ref: $referenceNo", 'payments');

    // Notify Customer
    add_notification(
        $pdo, 
        (int)$txn['customer_id'], 
        'Order Refunded', 
        "Your order #{$saleInfo['sale_code']} has been cancelled and a refund of " . money($txn['amount']) . " has been issued via GCash.", 
        'refund',
        $saleInfo['sale_code']
    );

    send_admin_notification_email(
        'Refund Processed',
        "A refund has been processed by the admin.",
        [
            'Order' => ($saleInfo['sale_code'] ?? 'N/A'),
            'Amount' => money($txn['amount']),
            'Refund Ref' => $referenceNo
        ],
        'Success',
        'View Transactions',
        '../transactions.php'
    );

    $pdo->commit();
    redirect_with_message('transactions.php', 'Transaction marked as Refunded and order cancelled.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    redirect_with_message('transactions.php', 'Error: ' . $e->getMessage(), 'error');
}

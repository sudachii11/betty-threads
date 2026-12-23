<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || isset($_POST['ajax']);

function send_refund_response(string $message, string $type = 'success', array $extra = []) {
    global $isAjax;
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(['success' => ($type === 'success'), 'message' => $message], $extra));
        exit;
    }
    redirect_with_message('customer_order.php', $message, $type);
}

if (($_SESSION['user']['user_type'] ?? '') !== 'customer') {
    send_refund_response('Unauthorized access.', 'error');
}

$id = (int)($_POST['id'] ?? 0);
$referenceNo = trim($_POST['reference_no'] ?? '');
$reason = trim($_POST['reason'] ?? '');
$userId = (int)($_SESSION['user']['id'] ?? 0);

if (!$id || !$reason) {
    send_refund_response('All fields are required.', 'error');
}

$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ? AND customer_id = ?", [$id, $userId]);
if (!$txn) {
    send_refund_response('Order not found.', 'error');
}

$proofPaths = [];
if (!empty($_FILES['proof']['name'][0])) {
    $uploadDir = '../uploads/refund_proofs/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    foreach ($_FILES['proof']['name'] as $i => $originalName) {
        if ($_FILES['proof']['error'][$i] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $newFileName = 'req_refund_' . time() . '_' . $i . '_' . mt_rand(1000, 9999) . '.' . $ext;
            
            if (move_uploaded_file($_FILES['proof']['tmp_name'][$i], $uploadDir . $newFileName)) {
                $proofPaths[] = 'uploads/refund_proofs/' . $newFileName;
            }
        }
    }
}

if (empty($proofPaths)) {
    send_refund_response('Refund proof images are required.', 'error');
}

$proofPathString = implode(',', $proofPaths);

try {
    $pdo->beginTransaction();

    // 1. Update Transaction status to 'Refund Requested'
    $stmt = $pdo->prepare("UPDATE transactions SET status = 'Refund Requested', rejection_reason = ?, refund_proof_path = ?, refund_reference_no = ? WHERE id = ?");
    $stmt->execute([$reason, $proofPathString, $referenceNo, $id]);

    // 2. Log activity
    log_activity($pdo, 'Refund Requested', "Customer requested a refund for transaction #{$id}.", 'payments');

    // 3. Notify Admin
    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    $saleCode = $saleInfo['sale_code'] ?? 'Unknown';

    add_system_notification(
        $pdo,
        'admin',
        'Refund Request Received',
        "Customer {$_SESSION['user']['full_name']} requested a refund for Order {$saleCode}.",
        'payment',
        $saleCode
    );

    send_admin_notification_email(
        'Refund Request',
        "A customer has submitted a refund request.",
        [
            'Customer' => $_SESSION['user']['full_name'],
            'Order' => $saleCode,
            'Reason' => $reason
        ],
        'Warning',
        'Review Refund Request',
        '../transactions.php'
    );

    $pdo->commit();
    send_refund_response('Your refund request has been submitted successfully.', 'success', [
        'txn_id' => $id,
        'sale_code' => $saleCode
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    send_refund_response('Error: ' . $e->getMessage(), 'error');
}

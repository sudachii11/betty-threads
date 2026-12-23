<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || isset($_POST['ajax']);

function send_resend_response(string $message, string $type = 'success', array $extra = []) {
    global $isAjax;
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(['success' => ($type === 'success'), 'message' => $message], $extra));
        exit;
    }
    redirect_with_message('customer_order.php', $message, $type);
}

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    send_resend_response('Access denied.', 'error');
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
$txId = (int)($_POST['transaction_id'] ?? 0);
$saleCode = trim($_POST['sale_code'] ?? '');
$referenceNo = trim($_POST['reference_no'] ?? '');

if (!$txId || !$saleCode || !$referenceNo) {
    send_resend_response('Missing required information.', 'error');
}

if (strlen($referenceNo) > 21) {
    send_resend_response('Reference number cannot exceed 21 characters.', 'error');
}

// Ensure reference number has not been used in another transaction (excluding this one)
$existingTxn = fetch_one($pdo, "SELECT id FROM transactions WHERE LOWER(TRIM(reference_no)) = LOWER(TRIM(?)) AND id != ? AND status != 'Rejected' LIMIT 1", [$referenceNo, $txId]);
if ($existingTxn) {
    send_resend_response('The reference number (' . htmlspecialchars($referenceNo) . ') has already been used in another order. Please upload a unique receipt.', 'error');
}

if (empty($_FILES['proof_of_payment']['name'])) {
    send_resend_response('New proof of payment is required.', 'error');
}

// Security check: Transaction must belong to user and be Rejected
$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ? AND customer_id = ?", [$txId, $userId]);
if (!$txn) {
    send_resend_response('Transaction not found.', 'error');
}
if ($txn['status'] !== 'Rejected') {
    send_resend_response('Only rejected payments can be resent.', 'error');
}

$proofPath = $txn['proof_path'];

// Handle File Upload
if (!empty($_FILES['proof_of_payment']['name']) && $_FILES['proof_of_payment']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../uploads/payment_proofs/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $originalName = $_FILES['proof_of_payment']['name'];
    $tmpName = $_FILES['proof_of_payment']['tmp_name'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];

    if (!in_array($extension, $allowed, true)) {
        send_resend_response('Invalid file type.', 'error');
    }

    $newFileName = 'resend_' . time() . '_' . mt_rand(1000, 9999) . '.' . $extension;
    $destination = $uploadDir . $newFileName;

    if (move_uploaded_file($tmpName, $destination)) {
        $proofPath = 'uploads/payment_proofs/' . $newFileName;
    } else {
        send_resend_response('Failed to upload photo.', 'error');
    }
}

// Server-side OCR validation
$ocrText = strtolower($_POST['ocr_text'] ?? '');
if ($ocrText === '') {
    send_resend_response('Missing receipt validation text. Please make sure the uploaded image is clear.', 'error');
}
$amountStr = (string)(float)$txn['amount'];
$amountFormatted = number_format($txn['amount'], 2, '.', '');
$normalizedOcr = str_replace(',', '', $ocrText);

if (strpos($normalizedOcr, $amountStr) === false && strpos($normalizedOcr, $amountFormatted) === false) {
    send_resend_response('The expected total (₱' . $amountFormatted . ') does not match the amount on the uploaded receipt.', 'error');
}

try {
    $pdo->beginTransaction();

    // Update Transaction back to Pending and CLEAR rejection reason
    $pdo->prepare("UPDATE transactions SET reference_no = ?, proof_path = ?, status = 'Pending', rejection_reason = NULL, transaction_date = NOW() WHERE id = ?")
        ->execute([$referenceNo, $proofPath, $txId]);

    // Update associated Sales items back to Completed (or Pending if you prefer)
    $pdo->prepare("UPDATE sales SET status = 'Completed' WHERE sale_code = ?")
        ->execute([$saleCode]);

    log_activity($pdo, 'Payment Resent', "Customer resent payment for Order $saleCode (Ref: $referenceNo)", 'payments');

    $pdo->commit();
    send_resend_response('Payment proof resent successfully. Waiting for admin verification.', 'success', [
        'txn_id' => $txId,
        'sale_code' => $saleCode,
        'reference_no' => $referenceNo,
        'proof_path' => $proofPath
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    send_resend_response('Error: ' . $e->getMessage(), 'error');
}

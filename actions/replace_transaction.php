<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$id = (int)($_GET['id'] ?? 0);
$type = $_GET['type'] ?? 'preference'; // 'preference' or 'damage'

$txn = fetch_one($pdo, 'SELECT * FROM transactions WHERE id = ?', [$id]);
if (!$txn) {
    header('Location: ../transactions.php?message=' . urlencode('Transaction not found.') . '&type=error');
    exit;
}

try {
    $pdo->beginTransaction();

    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    $saleCode = $saleInfo ? $saleInfo['sale_code'] : 'Unknown';

    $replType = ($type === 'damage') ? 'damage' : 'exchange';
    if ($type === 'damage') {
        $logMsg = "Replacement processed for Order #{$saleCode} due to product damage.";
        $notifMsg = "Your replacement for damaged items in Order #{$saleCode} has been logged. Thank you for your patience!";
        $systemMsg = "Replacement for damaged items in Order #{$saleCode} processed. Please ensure the defective stock is added to Damaged Inventory.";
    } else {
        $logMsg = "Replacement (Size/Color) processed for Order #{$saleCode}.";
        $notifMsg = "Your item replacement (Size/Color) for Order #{$saleCode} has been logged.";
        $systemMsg = "Replacement (Size/Color) processed for Order #{$saleCode}.";
    }

    // Set replacement_status to 'Replacement Completed', preserving or setting replacement_type
    $pdo->prepare("
        UPDATE transactions 
        SET replacement_type = COALESCE(replacement_type, ?), 
            replacement_status = 'Replacement Completed' 
        WHERE id = ?
    ")->execute([$replType, $id]);

    // Also update any matching customer request to Approved
    $pdo->prepare("
        UPDATE customer_requests 
        SET status = 'Approved', admin_notes = COALESCE(admin_notes, 'Replacement completed in-store.') 
        WHERE (transaction_id = ? OR sale_code = ?) AND request_type = ?
    ")->execute([$id, $saleCode, $replType]);

    log_activity($pdo, 'Order Replacement', $logMsg, 'info');

    // Notify Customer
    add_notification(
        $pdo, 
        (int)$txn['customer_id'], 
        'Replacement Processed', 
        $notifMsg, 
        'info',
        $saleCode
    );

    // Notify Staff
    add_system_notification(
        $pdo,
        'staff',
        'Replacement Logged',
        $systemMsg,
        'info',
        $saleCode
    );

    $pdo->commit();
    header('Location: ../transactions.php?message=' . urlencode('Replacement recorded successfully.'));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header('Location: ../transactions.php?message=' . urlencode('Action Failed: ' . $e->getMessage()) . '&type=error');
    exit;
}

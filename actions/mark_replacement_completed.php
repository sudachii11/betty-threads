<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_action_login();

// Allow only authorized admin/staff
if (!in_array(($_SESSION['user']['user_type'] ?? ''), ['admin', 'staff'], true)) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    redirect_with_message('../transactions.php', 'Unauthorized', 'error');
}

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if (!$id) {
    $msg = 'Invalid transaction ID.';
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
    redirect_with_message('../transactions.php', $msg, 'error');
}

$txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$id]);
if (!$txn) {
    $msg = 'Transaction not found.';
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
    redirect_with_message('../transactions.php', $msg, 'error');
}

try {
    $pdo->beginTransaction();

    // Idempotency check: if transaction is already completed, return early
    if (($txn['replacement_status'] ?? '') === 'Replacement Completed') {
        throw new Exception("Replacement is already marked as completed for this order.");
    }

    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    $saleCode = $saleInfo['sale_code'] ?? 'Unknown';

    $replType = $txn['replacement_type'] ?? 'exchange';
    $typeLabel = ($replType === 'damage') ? 'Damaged Item Replacement' : 'Size/Color Exchange';

    // --- INVENTORY ADJUSTMENT FOR ONLINE REPLACEMENTS ---
    if ($replType === 'exchange') {
        // Fetch all active/approved exchange requests for this transaction/sale that are not yet Replacement Completed
        $exchangeRequests = fetch_all(
            $pdo,
            "SELECT cr.*, s.quantity as sale_qty, s.unit_price as sale_unit_price, s.sale_date as orig_sale_date,
                    s.payment_method as orig_payment_method, s.customer_id as orig_cust_id,
                    s.customer_name as orig_cust_name, s.selected_color as orig_color, s.selected_size as orig_size
             FROM customer_requests cr
             LEFT JOIN sales s ON s.id = cr.sale_item_id
             WHERE (cr.transaction_id = ? OR cr.sale_code = ?)
               AND cr.request_type = 'exchange'
               AND cr.status IN ('Pending', 'Under Review', 'Approved')",
            [$id, $saleCode]
        );

        foreach ($exchangeRequests as $req) {
            execute_online_exchange_inventory($pdo, $req, $id, $saleCode, (int)($_SESSION['user']['id'] ?? 0));
        }
    } elseif ($replType === 'damage') {
        // Fetch all active/approved damage requests for this transaction/sale that are not yet Replacement Completed
        $damageRequests = fetch_all(
            $pdo,
            "SELECT cr.*, s.quantity as sale_qty, s.unit_price as sale_unit_price, s.sale_date as orig_sale_date,
                    s.payment_method as orig_payment_method, s.customer_id as orig_cust_id,
                    s.customer_name as orig_cust_name, s.selected_color as orig_color, s.selected_size as orig_size
             FROM customer_requests cr
             LEFT JOIN sales s ON s.id = cr.sale_item_id
             WHERE (cr.transaction_id = ? OR cr.sale_code = ?)
               AND cr.request_type = 'damage'
               AND cr.status IN ('Pending', 'Under Review', 'Approved')",
            [$id, $saleCode]
        );

        foreach ($damageRequests as $req) {
            execute_online_damage_replacement($pdo, $req, $id, $saleCode, (int)($_SESSION['user']['id'] ?? 0));
        }
    }

    // Update Transaction: preserve replacement_type, set replacement_status = 'Replacement Completed'
    // Ensure payment status remains VERIFIED (never changes payment status)
    $stmt = $pdo->prepare("
        UPDATE transactions 
        SET replacement_status = 'Replacement Completed',
            replacement_type = COALESCE(replacement_type, ?)
        WHERE id = ?
    ");
    $stmt->execute([$replType, $id]);

    // Also update matching customer_requests for this transaction/sale_code to 'Replacement Completed'
    $pdo->prepare("
        UPDATE customer_requests
        SET status = 'Replacement Completed',
            admin_notes = COALESCE(admin_notes, 'Replacement completed in-store.'),
            reviewed_by = ?,
            reviewed_at = NOW()
        WHERE (transaction_id = ? OR sale_code = ?)
          AND status IN ('Pending', 'Under Review', 'Approved')
    ")->execute([(int)($_SESSION['user']['id'] ?? 0), $id, $saleCode]);

    // Log Activity
    $adminName = $_SESSION['user']['full_name'] ?? 'Admin';
    log_activity(
        $pdo,
        'Replacement Completed',
        "{$adminName} marked {$typeLabel} for Order #{$saleCode} as Replacement Completed after physical in-store visit.",
        'support'
    );

    // Notify Customer
    add_notification(
        $pdo,
        (int)$txn['customer_id'],
        "{$typeLabel} Completed",
        "Your {$typeLabel} for Order #{$saleCode} has been completed at our store. Thank you for shopping with Betty Threads!",
        'order',
        $saleCode
    );

    $pdo->commit();

    $msg = "Replacement for Order #{$saleCode} marked as completed successfully.";
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $msg,
            'replacement_status' => 'Replacement Completed'
        ]);
        exit;
    }

    redirect_with_message('../transactions.php', $msg);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $msg = 'Failed to mark replacement as completed: ' . $e->getMessage();
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
    redirect_with_message('../transactions.php', $msg, 'error');
}

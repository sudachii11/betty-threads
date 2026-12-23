<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_action_login();

if (!in_array(($_SESSION['user']['user_type'] ?? ''), ['admin', 'staff'], true)) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    redirect_with_message('transactions.php', 'Unauthorized', 'error');
}

$requestId = (int)($_POST['request_id'] ?? 0);
$newStatus = trim($_POST['status'] ?? '');
$adminNotes = trim($_POST['admin_notes'] ?? '');
$reviewerId = (int)($_SESSION['user']['id'] ?? 0);

$allowedStatuses = ['Pending', 'Under Review', 'Approved', 'Rejected', 'Replacement Completed'];
if (!$requestId || !in_array($newStatus, $allowedStatuses, true)) {
    $msg = 'Invalid request parameters.';
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
    redirect_with_message('transactions.php', $msg, 'error');
}

$request = fetch_one($pdo, "SELECT * FROM customer_requests WHERE id = ?", [$requestId]);
if (!$request) {
    $msg = 'Customer request not found.';
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
    redirect_with_message('transactions.php', $msg, 'error');
}

try {
    $pdo->beginTransaction();

    $reqType = $request['request_type'] ?? 'exchange';
    $txnId = (int)($request['transaction_id'] ?? 0);

    // --- SHOP POLICY VALIDATION FOR EXCHANGES ---
    if ($reqType === 'exchange' && in_array($newStatus, ['Approved', 'Replacement Completed'], true)) {
        $origUnitPrice = (float)($request['original_price'] ?? 0);
        $replUnitPrice = (float)($request['replacement_price'] ?? 0);

        if ($origUnitPrice <= 0 || $replUnitPrice <= 0) {
            $oldProd = fetch_one($pdo, "SELECT name, price FROM products WHERE id = ?", [$request['product_id']]);
            $whereParts = ["name = ?", "is_archived = 0"];
            $params = [$oldProd['name'] ?? ''];
            if (!empty($request['requested_color'])) { $whereParts[] = "color = ?"; $params[] = $request['requested_color']; }
            if (!empty($request['requested_size'])) { $whereParts[] = "size = ?"; $params[] = $request['requested_size']; }
            $newProd = fetch_one($pdo, "SELECT id, price FROM products WHERE " . implode(' AND ', $whereParts) . " LIMIT 1", $params);
            if ($origUnitPrice <= 0 && $oldProd) $origUnitPrice = (float)$oldProd['price'];
            if ($replUnitPrice <= 0 && $newProd) $replUnitPrice = (float)$newProd['price'];
        }

        if (($replUnitPrice - $origUnitPrice) < -0.001) {
            throw new Exception("Shop policy rejects lower-priced replacements. Replacement price (₱" . number_format($replUnitPrice, 2) . ") is lower than original item (₱" . number_format($origUnitPrice, 2) . "). This request cannot be approved.");
        }
    }

    // --- INVENTORY ADJUSTMENT IF MARKING AS REPLACEMENT COMPLETED ---
    // Note: Updating request status must NOT automatically mark an additional payment as paid.
    if ($newStatus === 'Replacement Completed' && ($request['status'] ?? '') !== 'Replacement Completed') {
        $saleCode = $request['sale_code'] ?? '';
        if (!$saleCode && $txnId > 0) {
            $txnRow = fetch_one($pdo, "SELECT s.sale_code FROM transactions t LEFT JOIN sales s ON s.id = t.sale_id WHERE t.id = ?", [$txnId]);
            $saleCode = $txnRow['sale_code'] ?? '';
        }
        if ($reqType === 'exchange') {
            execute_online_exchange_inventory($pdo, $request, $txnId, $saleCode, $reviewerId);
        } elseif ($reqType === 'damage') {
            execute_online_damage_replacement($pdo, $request, $txnId, $saleCode, $reviewerId);
        }
    }

    $stmt = $pdo->prepare("
        UPDATE customer_requests
        SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $adminNotes, $reviewerId, $requestId]);

    // Update transaction replacement_status and keep replacement_type
    $txnId = (int)($request['transaction_id'] ?? 0);
    if ($txnId > 0) {
        if ($newStatus === 'Replacement Completed') {
            $pdo->prepare("
                UPDATE transactions 
                SET replacement_type = COALESCE(replacement_type, ?), 
                    replacement_status = 'Replacement Completed' 
                WHERE id = ?
            ")->execute([$reqType, $txnId]);
        } elseif ($newStatus === 'Rejected') {
            // Check if there are other active requests
            $otherActive = fetch_one(
                $pdo,
                "SELECT id, request_type FROM customer_requests WHERE transaction_id = ? AND id != ? AND status NOT IN ('Rejected') ORDER BY id DESC LIMIT 1",
                [$txnId, $requestId]
            );
            if (!$otherActive) {
                $pdo->prepare("UPDATE transactions SET replacement_status = NULL WHERE id = ?")->execute([$txnId]);
            }
        } else {
            // Pending, Under Review, or Approved -> Set Awaiting status
            $awaitingStatus = ($reqType === 'exchange') ? 'Awaiting In-Store Exchange' : 'Awaiting In-Store Replacement';
            $pdo->prepare("
                UPDATE transactions 
                SET replacement_type = COALESCE(replacement_type, ?), 
                    replacement_status = ? 
                WHERE id = ?
            ")->execute([$reqType, $awaitingStatus, $txnId]);
        }
    }

    $typeLabel = $request['request_type'] === 'exchange' ? 'Size/Color Exchange' : 'Damaged Item Replacement';

    // Notify customer
    $custNotifMsg = "Your {$typeLabel} request for Order #{$request['sale_code']} is now {$newStatus}.";
    if ($newStatus === 'Under Review') {
        $custNotifMsg = "Your {$typeLabel} request for Order #{$request['sale_code']} is currently Under Review by our team.";
    } elseif ($newStatus === 'Approved') {
        $custNotifMsg .= " Please bring the item to our physical store to complete the replacement.";
    } elseif ($newStatus === 'Replacement Completed') {
        $custNotifMsg = "Your {$typeLabel} for Order #{$request['sale_code']} has been completed at our store. Thank you!";
    } elseif ($newStatus === 'Rejected') {
        $custNotifMsg = "Your {$typeLabel} request for Order #{$request['sale_code']} was not approved.";
    }

    if (!empty($adminNotes)) {
        $custNotifMsg .= " Note: {$adminNotes}";
    }

    add_notification(
        $pdo,
        (int)$request['customer_id'],
        "{$typeLabel} Request: {$newStatus}",
        $custNotifMsg,
        'order',
        $request['sale_code']
    );

    // Log Activity
    $reviewerName = $_SESSION['user']['full_name'] ?? 'Admin';
    log_activity(
        $pdo,
        "Customer Request {$newStatus}",
        "{$reviewerName} updated {$typeLabel} request (#{$requestId}) for Order #{$request['sale_code']} to {$newStatus}.",
        'support'
    );

    $pdo->commit();

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => "Request status updated to {$newStatus} successfully.",
            'new_status' => $newStatus,
            'request_id' => $requestId
        ]);
        exit;
    }

    redirect_with_message('transactions.php', "Request status updated to {$newStatus} successfully.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    redirect_with_message('transactions.php', 'Error updating request: ' . $e->getMessage(), 'error');
}

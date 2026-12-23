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

function send_request_response(string $message, string $type = 'success', array $extra = []) {
    global $isAjax;
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(['success' => ($type === 'success'), 'message' => $message], $extra));
        exit;
    }
    redirect_with_message('customer_order.php', $message, $type);
}

if (($_SESSION['user']['user_type'] ?? '') !== 'customer') {
    send_request_response('Unauthorized access.', 'error');
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
$transactionId = (int)($_POST['transaction_id'] ?? 0);
$saleCode = trim($_POST['sale_code'] ?? '');
$requestType = trim($_POST['request_type'] ?? ''); // 'exchange' or 'damage'
$saleItemId = (int)($_POST['sale_item_id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);

if (!$transactionId || !$saleCode || !$requestType || !$productId) {
    send_request_response('Missing required request parameters.', 'error');
}

if (!in_array($requestType, ['exchange', 'damage'], true)) {
    send_request_response('Invalid request type.', 'error');
}

// Verify transaction belongs to this customer and status is Order Received (fulfillment_status = Completed)
$txn = fetch_one(
    $pdo,
    "SELECT t.*, s.customer_id as sale_customer_id 
     FROM transactions t 
     LEFT JOIN sales s ON s.id = t.sale_id
     WHERE t.id = ? AND (t.customer_id = ? OR s.customer_id = ?)",
    [$transactionId, $userId, $userId]
);

if (!$txn) {
    send_request_response('Order not found or access denied.', 'error');
}

if (($txn['fulfillment_status'] ?? '') !== 'Completed') {
    send_request_response('Requests can only be submitted once the order is marked as "Order Received".', 'error');
}

// Check for existing pending/active request for the same item and request type (prevent duplicates)
$existing = fetch_one(
    $pdo,
    "SELECT id FROM customer_requests 
     WHERE transaction_id = ? 
       AND product_id = ? 
       AND request_type = ? 
       AND status IN ('Pending', 'Under Review', 'Approved', 'Awaiting In-Store Exchange', 'Awaiting In-Store Replacement')",
    [$transactionId, $productId, $requestType]
);

if ($existing) {
    $typeName = $requestType === 'exchange' ? 'size/color exchange' : 'damaged item replacement';
    send_request_response("You already have an active {$typeName} request pending review for this item.", 'error');
}

// Fetch affected product name
$product = fetch_one($pdo, "SELECT id, name, price FROM products WHERE id = ?", [$productId]);
$productName = $product['name'] ?? 'Product';

$requestedColor = null;
$requestedSize = null;
$reason = null;
$damageDescription = null;
$proofImages = null;

if ($requestType === 'exchange') {
    $requestedColor = trim($_POST['requested_color'] ?? '');
    $requestedSize = trim($_POST['requested_size'] ?? '');
    $reason = trim($_POST['exchange_reason'] ?? '');

    if (empty($requestedColor) && empty($requestedSize)) {
        send_request_response('Please select a requested color or size for the exchange.', 'error');
    }
    if (empty($reason)) {
        send_request_response('Please provide a reason for the exchange request.', 'error');
    }

    if (!$product) {
        send_request_response('Selected product to exchange was not found.', 'error');
    }

    // Determine exchange item quantity from sale record
    $saleItemQty = 1;
    if ($saleItemId > 0) {
        $saleItemRow = fetch_one($pdo, "SELECT quantity, unit_price FROM sales WHERE id = ?", [$saleItemId]);
        if ($saleItemRow && (int)$saleItemRow['quantity'] > 0) {
            $saleItemQty = (int)$saleItemRow['quantity'];
        }
    }

    // Server-side validation: Check that the requested variant exists and has sufficient stock
    $variantWhere = ["name = ?", "is_archived = 0"];
    $variantParams = [$product['name']];
    if ($requestedColor !== '') {
        $variantWhere[] = "color = ?";
        $variantParams[] = $requestedColor;
    }
    if ($requestedSize !== '') {
        $variantWhere[] = "size = ?";
        $variantParams[] = $requestedSize;
    }

    $validVariant = fetch_one(
        $pdo,
        "SELECT id, name, color, size, price, stock_quantity FROM products WHERE " . implode(' AND ', $variantWhere) . " LIMIT 1",
        $variantParams
    );

    if (!$validVariant) {
        send_request_response('The requested color/size variant is invalid or does not exist for this product.', 'error');
    }

    if ((int)$validVariant['stock_quantity'] <= 0) {
        send_request_response('The requested variant is currently out of stock. Please select another available variant.', 'error');
    }

    // Calculate price difference and enforce shop policy:
    // Reject lower-priced replacements; allow equal without extra pay; require positive price difference.
    $origUnitPrice = (float)($saleItemRow['unit_price'] ?? $product['price'] ?? 0);
    $replUnitPrice = (float)$validVariant['price'];
    $unitDiff = $replUnitPrice - $origUnitPrice;

    if ($unitDiff < -0.001) {
        $msg = 'Exchange rejected by store policy: the requested variant (₱' . number_format($replUnitPrice, 2) . ') is lower-priced than your original item (₱' . number_format($origUnitPrice, 2) . '). Exchanges for lower-priced items are not permitted. Please choose an item of equal or higher value.';
        send_request_response($msg, 'error');
    }

    $replacementProductId = (int)$validVariant['id'];
    $totalPriceDiff = max(0, $unitDiff * $saleItemQty);
    $exchangePaymentStatus = ($totalPriceDiff > 0) ? 'Pending' : 'None';
} elseif ($requestType === 'damage') {
    $damageDescription = trim($_POST['damage_description'] ?? '');
    if (empty($damageDescription)) {
        send_request_response('Please describe the damage in detail.', 'error');
    }

    // Determine purchased quantity and unit price from sale item
    $saleItemRow = null;
    if ($saleItemId > 0) {
        $saleItemRow = fetch_one($pdo, "SELECT id, quantity, unit_price FROM sales WHERE id = ?", [$saleItemId]);
    }
    if (!$saleItemRow) {
        $saleItemRow = fetch_one($pdo, "SELECT id, quantity, unit_price FROM sales WHERE (sale_code = ? OR id = ?) AND product_id = ? LIMIT 1", [$saleCode, $txn['sale_id'] ?? 0, $productId]);
        if ($saleItemRow) {
            $saleItemId = (int)$saleItemRow['id'];
        }
    }

    $purchasedQty = ($saleItemRow && (int)$saleItemRow['quantity'] > 0) ? (int)$saleItemRow['quantity'] : 1;
    $unitPrice = (float)($saleItemRow['unit_price'] ?? $product['price'] ?? 0);

    // Validate damaged_quantity: required, min 1, max purchased quantity
    $damagedQuantity = isset($_POST['damaged_quantity']) ? (int)$_POST['damaged_quantity'] : 1;
    if ($damagedQuantity < 1 || $damagedQuantity > $purchasedQty) {
        send_request_response("Invalid damaged quantity selected. Must be between 1 and {$purchasedQty}.", 'error');
    }

    $origUnitPrice = $unitPrice;
    $replUnitPrice = $unitPrice;
    $totalPriceDiff = 0.00;

    $uploadedPaths = [];
    if (!empty($_FILES['damage_photos']['name'][0])) {
        $uploadDir = '../uploads/damage_reports/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        foreach ($_FILES['damage_photos']['name'] as $i => $origName) {
            if ($_FILES['damage_photos']['error'][$i] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExts, true)) {
                    $newFilename = 'dmg_' . time() . '_' . $i . '_' . mt_rand(1000, 9999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['damage_photos']['tmp_name'][$i], $uploadDir . $newFilename)) {
                        $uploadedPaths[] = 'uploads/damage_reports/' . $newFilename;
                    }
                }
            }
        }
    }

    if (empty($uploadedPaths)) {
        send_request_response('Please upload at least one photo showing the damaged item.', 'error');
    }
    $proofImages = implode(',', $uploadedPaths);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO customer_requests (
            transaction_id,
            sale_code,
            customer_id,
            request_type,
            sale_item_id,
            damaged_quantity,
            product_id,
            replacement_product_id,
            original_price,
            replacement_price,
            price_difference,
            requested_color,
            requested_size,
            reason,
            damage_description,
            proof_images,
            status,
            payment_status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, NOW())
    ");

    $stmt->execute([
        $transactionId,
        $saleCode,
        $userId,
        $requestType,
        $saleItemId > 0 ? $saleItemId : null,
        ($requestType === 'damage') ? $damagedQuantity : null,
        $productId,
        $replacementProductId ?? null,
        $origUnitPrice ?? 0.00,
        $replUnitPrice ?? 0.00,
        $totalPriceDiff ?? 0.00,
        $requestedColor,
        $requestedSize,
        $reason,
        $damageDescription,
        $proofImages,
        $exchangePaymentStatus ?? 'None'
    ]);

    $requestId = (int)$pdo->lastInsertId();

    // Update Transaction replacement fields (Keep payment_status as VERIFIED)
    $replacementStatus = ($requestType === 'exchange') 
        ? 'Awaiting In-Store Exchange' 
        : 'Awaiting In-Store Replacement';

    $updateTxn = $pdo->prepare("
        UPDATE transactions 
        SET replacement_type = ?, replacement_status = ? 
        WHERE id = ?
    ");
    $updateTxn->execute([$requestType, $replacementStatus, $transactionId]);

    $customerName = $_SESSION['user']['full_name'] ?? 'Customer';
    $labelType = $requestType === 'exchange' ? 'Size/Color Exchange' : 'Damaged Item Replacement';

    // 1. Log Activity
    log_activity(
        $pdo,
        "Customer {$labelType} Request",
        "Customer {$customerName} submitted {$labelType} for {$productName} (Order #{$saleCode}). Must be completed in store upon approval.",
        'support'
    );

    // 2. Notify Admin via System Notification
    add_system_notification(
        $pdo,
        'admin',
        "New {$labelType} Request",
        "Customer {$customerName} submitted a {$labelType} request for Order #{$saleCode} ({$productName}). Pending store review.",
        'order',
        $saleCode
    );

    // 3. Notify Admin via Email
    try {
        $emailDetails = [
            'Customer' => $customerName,
            'Order' => '#' . $saleCode,
            'Item' => $productName,
            'Request Type' => $labelType
        ];
        if ($requestType === 'exchange') {
            if ($requestedColor) $emailDetails['Requested Color'] = $requestedColor;
            if ($requestedSize) $emailDetails['Requested Size'] = $requestedSize;
            $emailDetails['Reason'] = $reason;
        } else {
            $emailDetails['Damaged Quantity'] = $damagedQuantity . ' of ' . $purchasedQty . ' purchased';
            $emailDetails['Remaining Undamaged'] = max(0, $purchasedQty - $damagedQuantity) . ' unit(s)';
            $emailDetails['Replacement Value'] = '₱' . number_format($unitPrice * $damagedQuantity, 2);
            $emailDetails['Damage Notes'] = $damageDescription;
        }
        $emailDetails['Policy Notice'] = 'Physical in-store visit required for completion once reviewed.';

        send_admin_notification_email(
            "New {$labelType} Request",
            "A customer has requested a {$labelType} for Order #{$saleCode}.",
            $emailDetails,
            'Warning',
            'Review in Transactions',
            '../transactions.php?search=' . urlencode($saleCode)
        );
    } catch (Throwable $mailEx) {
        error_log("Failed to send customer request admin notification email: " . $mailEx->getMessage());
    }

    $pdo->commit();

    send_request_response(
        'Your request has been submitted for store review.',
        'success',
        [
            'request_id' => $requestId,
            'transaction_id' => $transactionId,
            'sale_code' => $saleCode,
            'request_type' => $requestType
        ]
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Customer request submission error: " . $e->getMessage());
    send_request_response('Failed to submit request: ' . $e->getMessage(), 'error');
}

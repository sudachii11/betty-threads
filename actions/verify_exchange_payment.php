<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_action_login();

if (!in_array(($_SESSION['user']['user_type'] ?? ''), ['admin', 'staff'], true)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$requestId = (int)($_POST['request_id'] ?? 0);
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash');
$referenceNo = trim($_POST['reference_no'] ?? '');
$adminNotes = trim($_POST['admin_notes'] ?? '');
$reviewerId = (int)($_SESSION['user']['id'] ?? 0);
$reviewerName = $_SESSION['user']['full_name'] ?? 'Admin';

if (!$requestId) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request ID.']);
    exit;
}

$req = fetch_one($pdo, "SELECT * FROM customer_requests WHERE id = ?", [$requestId]);
if (!$req) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Customer request not found.']);
    exit;
}

if ($req['request_type'] !== 'exchange') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'This request is not an exchange.']);
    exit;
}

// Recalculate the correct price difference (additional payment = repl price − orig price)
// to guard against old records where price_difference was stored as the full replacement price.
$origUnitPrice = (float)($req['original_price'] ?? 0);
if ($origUnitPrice <= 0 && !empty($req['sale_item_id'])) {
    $saleItem = fetch_one($pdo, "SELECT unit_price FROM sales WHERE id = ?", [$req['sale_item_id']]);
    $origUnitPrice = (float)($saleItem['unit_price'] ?? 0);
}
if ($origUnitPrice <= 0 && !empty($req['product_id'])) {
    $origProd = fetch_one($pdo, "SELECT price FROM products WHERE id = ?", [$req['product_id']]);
    $origUnitPrice = (float)($origProd['price'] ?? 0);
}

$replUnitPrice = (float)($req['replacement_price'] ?? 0);
if ($replUnitPrice <= 0 && !empty($req['replacement_product_id'])) {
    $replProd = fetch_one($pdo, "SELECT price FROM products WHERE id = ?", [$req['replacement_product_id']]);
    $replUnitPrice = (float)($replProd['price'] ?? 0);
}
if ($replUnitPrice <= 0 && (!empty($req['requested_color']) || !empty($req['requested_size']))) {
    $origProdName = fetch_one($pdo, "SELECT name FROM products WHERE id = ?", [$req['product_id']]);
    if ($origProdName) {
        $rWhere = ["name = ?", "is_archived = 0"];
        $rParams = [$origProdName['name']];
        if (!empty($req['requested_color'])) { $rWhere[] = "color = ?"; $rParams[] = $req['requested_color']; }
        if (!empty($req['requested_size']))  { $rWhere[] = "size = ?";  $rParams[] = $req['requested_size']; }
        $foundRepl = fetch_one($pdo, "SELECT price FROM products WHERE " . implode(' AND ', $rWhere) . " LIMIT 1", $rParams);
        if ($foundRepl) $replUnitPrice = (float)$foundRepl['price'];
    }
}

$qty = 1;
if (!empty($req['sale_item_id'])) {
    $si = fetch_one($pdo, "SELECT quantity FROM sales WHERE id = ?", [$req['sale_item_id']]);
    if ($si && (int)$si['quantity'] > 0) $qty = (int)$si['quantity'];
}

$unitAdditional = max(0, $replUnitPrice - $origUnitPrice);
$priceDiff = $unitAdditional * $qty;

if ($priceDiff <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No additional payment required for this exchange (price difference is ₱0.00).']);
    exit;
}

if (($req['payment_status'] ?? '') === 'Verified') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Additional payment has already been verified.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $ref = $referenceNo ?: ('REF-EX-' . strtoupper(substr(md5(uniqid((string)$requestId, true)), 0, 8)));

    // 1. Update customer_requests payment fields
    $stmt = $pdo->prepare("
        UPDATE customer_requests
        SET payment_status = 'Verified',
            payment_reference = ?,
            payment_date = NOW(),
            reviewed_by = ?,
            admin_notes = CASE 
                WHEN ? != '' THEN CONCAT(COALESCE(admin_notes, ''), ' | Payment note: ', ?)
                ELSE admin_notes 
            END
        WHERE id = ?
    ");
    $stmt->execute([$ref, $reviewerId, $adminNotes, $adminNotes, $requestId]);

    // 2. Record additional payment separately and count as collected revenue
    $saleCode = $req['sale_code'];
    $customerId = (int)($req['customer_id'] ?? 0);
    $origSale = fetch_one($pdo, "SELECT customer_name, payment_method FROM sales WHERE sale_code = ? LIMIT 1", [$saleCode]);
    $customerName = $origSale['customer_name'] ?? 'Customer';

    $replProdId = (int)($req['replacement_product_id'] ?? 0);
    if (!$replProdId) {
        $origProd = fetch_one($pdo, "SELECT name FROM products WHERE id = ?", [$req['product_id']]);
        $where = ["name = ?", "is_archived = 0"];
        $p = [$origProd['name'] ?? ''];
        if (!empty($req['requested_color'])) { $where[] = "color = ?"; $p[] = $req['requested_color']; }
        if (!empty($req['requested_size'])) { $where[] = "size = ?"; $p[] = $req['requested_size']; }
        $found = fetch_one($pdo, "SELECT id FROM products WHERE " . implode(' AND ', $where) . " LIMIT 1", $p);
        $replProdId = $found ? (int)$found['id'] : (int)$req['product_id'];
    }

    $unitDiff = $unitAdditional;

    $pdo->prepare("
        INSERT INTO sales (
            sale_code,
            product_id,
            customer_id,
            customer_name,
            quantity,
            unit_price,
            total_amount,
            payment_method,
            status,
            sale_date,
            selected_color,
            selected_size
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Completed', NOW(), ?, ?)
    ")->execute([
        $saleCode,
        $replProdId,
        $customerId,
        $customerName,
        $qty,
        $unitDiff,
        $priceDiff,
        $paymentMethod,
        $req['requested_color'] ?? null,
        $req['requested_size'] ?? null
    ]);

    // 3. Log Activity
    log_activity(
        $pdo,
        'Exchange Payment Verified',
        "{$reviewerName} verified additional payment of ₱" . number_format($priceDiff, 2) . " ({$paymentMethod}, Ref: {$ref}) for exchange request #{$requestId} in Order #{$saleCode}.",
        'verified'
    );

    // 4. Notify Customer
    add_notification(
        $pdo,
        $customerId,
        'Exchange Payment Verified',
        "Your additional payment of ₱" . number_format($priceDiff, 2) . " for exchange in Order #{$saleCode} has been verified (Ref: {$ref}). Thank you!",
        'payment',
        $saleCode
    );

    $pdo->commit();

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Additional payment of ₱' . number_format($priceDiff, 2) . ' verified and recorded as collected revenue.',
        'payment_status' => 'Verified',
        'reference_no' => $ref
    ]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit;
}

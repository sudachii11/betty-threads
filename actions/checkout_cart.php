<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

$customer = 'Walk-in'; // Default since selection was removed
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash');

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart']) || empty($_SESSION['cart'])) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Current order is empty.']);
        exit;
    }
    redirect_with_message('products.php', 'Current order is empty.', 'error');
}

$cartRows = $_SESSION['cart'];
$productIds = [];

foreach ($cartRows as $row) {
    if (!empty($row['product_id'])) {
        $productIds[] = (int)$row['product_id'];
    }
}

$productIds = array_values(array_unique(array_filter($productIds)));

if (!$productIds) {
    redirect_with_message('products.php', 'Current order is empty.', 'error');
}

$placeholders = implode(',', array_fill(0, count($productIds), '?'));
$productRows = fetch_all($pdo, "SELECT * FROM products WHERE id IN ($placeholders) AND is_archived = 0", $productIds);

$productMap = [];
foreach ($productRows as $productRow) {
    $productMap[(int)$productRow['id']] = $productRow;
}

$items = [];
foreach ($cartRows as $cartKey => $row) {
    $productId = (int)($row['product_id'] ?? 0);
    $qty = (int)($row['qty'] ?? 0);

    if ($productId <= 0 || $qty <= 0 || !isset($productMap[$productId])) {
        continue;
    }

    $product = $productMap[$productId];

    $items[] = [
        'cart_key' => $cartKey,
        'id' => $productId,
        'name' => $product['name'],
        'price' => (float)$product['price'],
        'cart_qty' => $qty,
        'selected_color' => trim($row['selected_color'] ?? ''),
        'selected_size' => trim($row['selected_size'] ?? ''),
    ];
}

if (!$items) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Current order is empty.']);
        exit;
    }
    redirect_with_message('products.php', 'Current order is empty.', 'error');
}

$pdo->beginTransaction();

try {
    $reference = '';
    if ($paymentMethod === 'GCash') {
        $reference = trim($_POST['reference_number'] ?? '');
        if (empty($reference)) {
            throw new RuntimeException('GCash Reference Number is required.');
        }
    } else {
        $reference = 'REF-' . strtoupper(substr(md5(uniqid('guest', true)), 0, 10));
    }
    
    $saleCode = generateOrderID($pdo);
    
    // Calculate overall order total
    $orderTotal = 0;
    foreach ($items as $item) {
        $orderTotal += (float)$item['price'] * (int)$item['cart_qty'];
    }

    $firstSaleId = null;

    foreach ($items as $item) {
        $qty = (int)$item['cart_qty'];

        $fresh = fetch_one(
            $pdo,
            'SELECT * FROM products WHERE id = ? AND is_archived = 0 FOR UPDATE',
            [$item['id']]
        );

        if (!$fresh) {
            throw new RuntimeException('Product not found: ' . $item['name']);
        }

        if ((int)$fresh['stock_quantity'] < $qty) {
            throw new RuntimeException('Not enough stock for ' . $item['name']);
        }

        

        $total = (float)$item['price'] * $qty;

        $pdo->prepare(
            'INSERT INTO sales (
                sale_code,
                product_id,
                customer_name,
                quantity,
                unit_price,
                total_amount,
                payment_method,
                status,
                sale_date
            ) VALUES (?,?,?,?,?,?,?,"Completed",NOW())'
        )->execute([
            $saleCode,
            $item['id'],
            $customer,
            $qty,
            $item['price'],
            $total,
            $paymentMethod
        ]);

        $currentSaleId = (int)$pdo->lastInsertId();
        if ($firstSaleId === null) {
            $firstSaleId = $currentSaleId;
        }

        $pdo->prepare(
            'UPDATE products
             SET stock_quantity = stock_quantity - ?
             WHERE id = ?'
        )->execute([$qty, $item['id']]);
    }

    // Record the SINGLE transaction for the whole order
    if ($firstSaleId) {
        $pdo->prepare(
            'INSERT INTO transactions (
                sale_id,
                customer_name,
                reference_no,
                amount,
                status,
                transaction_date
            ) VALUES (?,?,?,?,"Verified",NOW())'
        )->execute([
            $firstSaleId,
            $customer,
            $reference,
            $orderTotal
        ]);
    }

    $processedByName = $_SESSION['user']['full_name'] ?? $_SESSION['user']['username'] ?? 'System User';
    log_activity($pdo, 'Sale Confirmed', 'Order ' . $saleCode . ' completed by ' . $processedByName . '.', 'payments');

    send_admin_notification_email(
        'New POS Order & Payment',
        "Admin/Staff ({$processedByName}) processed a POS Order.",
        [
            'Order' => $saleCode,
            'Total Amount' => money($orderTotal),
            'Processed By' => $processedByName
        ],
        'Normal',
        'View Orders',
        '../sales.php'
    );

    $pdo->commit();
    $_SESSION['cart'] = [];

    // Check and trigger stock alerts for each sold product
    if (function_exists('check_and_notify_stock_alerts')) {
        foreach ($items as $soldItem) {
            try {
                check_and_notify_stock_alerts($pdo, (int)$soldItem['id']);
            } catch (Throwable $e) {
                // Non-fatal: don't block checkout response
            }
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Sale completed successfully.',
            'sale_code' => $saleCode,
            'receipt_url' => 'receipt.php?modal=1&sale_code=' . urlencode($saleCode),
        ]);
        exit;
    }

    header('Location: ../products.php?receipt_code=' . urlencode($saleCode));
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Checkout failed: ' . $e->getMessage()
        ]);
        exit;
    }

    redirect_with_message('products.php', 'Checkout failed: ' . $e->getMessage(), 'error');
}
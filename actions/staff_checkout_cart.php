<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (!empty($_POST['ajax'])) 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

$currentStaffId = (int)($_SESSION['user']['id'] ?? 0);
if ($currentStaffId <= 0 || ($_SESSION['user_type'] ?? '') !== 'staff') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied. Valid staff login required.']);
        exit;
    }
    header('Location: ../login.php?message=' . urlencode('Access denied. Valid staff login required.') . '&type=error');
    exit;
}

$staffCart = $_SESSION['staff_cart'] ?? [];

if (empty($staffCart)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }
    header('Location: ../staff_products.php?message=' . urlencode('Cart is empty.') . '&type=error');
    exit;
}

$customer = 'Walk-in Customer'; // Default since selection was removed
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash');
$status = 'Completed';

try {
    $pdo->beginTransaction();

    $saleCode = generateOrderID($pdo);
    
    $reference = '';
    if ($paymentMethod === 'GCash') {
        $reference = trim($_POST['reference_number'] ?? '');
        if (empty($reference)) {
            throw new Exception('GCash Reference Number is required.');
        }
    } else {
        $reference = 'REF-' . strtoupper(substr(md5(uniqid('staff_guest', true)), 0, 10));
    }

    $firstSaleId = null;
    $grandTotal = 0;

    foreach ($staffCart as $row) {
        $productId = (int)$row['product_id'];
        $qty = (int)$row['qty'];

        $product = fetch_one(
            $pdo,
            'SELECT * FROM products WHERE id = ? AND is_archived = 0',
            [$productId]
        );

        if (!$product) {
            throw new Exception('Product not found.');
        }

        if ((int)$product['stock_quantity'] < $qty) {
            throw new Exception('Not enough stock for ' . $product['name']);
        }

        $unitPrice = isset($row['price']) ? (float)$row['price'] : (float)$product['price'];
        $total = $unitPrice * $qty;
        $grandTotal += $total;

        $selectedColor = trim($row['selected_color'] ?? '');
        $selectedSize = trim($row['selected_size'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | SAME STRUCTURE AS ADMIN create_sale.php
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare('
            INSERT INTO sales (
                sale_code,
                product_id,
                customer_name,
                quantity,
                unit_price,
                total_amount,
                payment_method,
                status,
                selected_color,
                selected_size,
                sale_date
            ) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())
        ');

        $stmt->execute([
            $saleCode,
            $productId,
            $customer,
            $qty,
            $unitPrice,
            $total,
            $paymentMethod,
            $status,
            $selectedColor,
            $selectedSize
        ]);

        $currentSaleId = (int)$pdo->lastInsertId();
        if ($firstSaleId === null) {
            $firstSaleId = $currentSaleId;
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE STOCK (SHARED WITH ADMIN)
        |--------------------------------------------------------------------------
        */
        $pdo->prepare('
            UPDATE products 
            SET stock_quantity = stock_quantity - ? 
            WHERE id = ?
        ')->execute([$qty, $productId]);
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT SINGLE TRANSACTION FOR THE WHOLE ORDER
    |--------------------------------------------------------------------------
    */
    if ($firstSaleId) {
        $pdo->prepare('
            INSERT INTO transactions (
                sale_id,
                customer_name,
                reference_no,
                amount,
                status,
                processed_by,
                transaction_date
            ) VALUES (?,?,?,?,?,?,NOW())
        ')->execute([
            $firstSaleId,
            $customer,
            $reference,
            $grandTotal,
            'Verified',
            $currentStaffId
        ]);

        log_activity(
            $pdo,
            'Staff Sale',
            'Order ' . $saleCode . ' processed by staff. Total: ' . money($grandTotal),
            'sell'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CLEAR STAFF CART
    |--------------------------------------------------------------------------
    */
    $_SESSION['staff_cart'] = [];

    try {
        send_admin_notification_email(
            'New Staff Order & Payment',
            "Staff processed a Walk-in Order. Please check the system.",
            [
                'Order' => $saleCode,
                'Total Amount' => money($grandTotal)
            ],
            'Normal',
            'View Orders',
            '../sales.php'
        );
    } catch (Throwable $mailEx) {
        // Log or silently ignore email failure so sales transaction proceeds safely
        error_log("Staff checkout email notification error: " . $mailEx->getMessage());
    }

    $pdo->commit();

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Sale completed successfully.',
            'receipt_code' => $saleCode,
            'sale_code' => $saleCode,
            'grand_total' => $grandTotal
        ]);
        exit;
    }

    header('Location: ../staff_products.php?receipt_code=' . urlencode($saleCode));
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }

    header('Location: ../staff_products.php?message=' . urlencode($e->getMessage()) . '&type=error');
    exit;
}
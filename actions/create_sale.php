<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$productId = (int)($_POST['product_id'] ?? 0);
$customer = trim($_POST['customer_name'] ?? 'Walk-in Customer');
$qty = max(1, (int)($_POST['quantity'] ?? 1));
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash');
$status = trim($_POST['status'] ?? 'Completed');

$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [$productId]);
if (!$product) redirect_with_message('sales.php', 'Selected product was not found.', 'error');
if ((int)$product['stock_quantity'] < $qty) redirect_with_message('sales.php', 'Not enough stock to complete the sale.', 'error');

$total = (float)$product['price'] * $qty;
$saleCode = generateOrderID($pdo);
$reference = 'REF-' . strtoupper(substr(md5(uniqid($customer, true)), 0, 10));

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO sales (sale_code, product_id, customer_name, quantity, unit_price, total_amount, payment_method, status, sale_date) VALUES (?,?,?,?,?,?,?,?,NOW())')->execute([$saleCode, $productId, $customer, $qty, $product['price'], $total, $paymentMethod, $status]);
    $saleId = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?')->execute([$qty, $productId]);
    $pdo->prepare('INSERT INTO transactions (sale_id, customer_name, reference_no, amount, status, processed_by, transaction_date) VALUES (?,?,?,?,?,?,NOW())')->execute([$saleId, $customer, $reference, $total, $status === 'Completed' ? 'Verified' : 'Pending', $_SESSION['user']['id'] ?? null]);
    log_activity($pdo, 'Sale Confirmed', 'Order ' . $saleCode . ' finalized by system.', 'sell');
    $pdo->commit();
    redirect_with_message('sales.php', 'Sale recorded successfully.');
} catch (Throwable $e) {
    $pdo->rollBack();
    redirect_with_message('sales.php', 'Unable to save sale: ' . $e->getMessage(), 'error');
}

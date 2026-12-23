<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied. Customer only.']);
    exit;
}

$customerId = (int)($_SESSION['user']['id'] ?? 0);
$productId  = (int)($_POST['product_id'] ?? 0);
$qty        = (int)($_POST['qty'] ?? 1);
$selectedColor = trim($_POST['selected_color'] ?? '');
$selectedSize  = trim($_POST['selected_size'] ?? '');

if ($productId <= 0) {
    redirect_with_message('customer_product.php', 'Invalid product.', 'error');
}
if ($qty < 1) $qty = 1;

$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [$productId]);
if (!$product) {
    redirect_with_message('customer_product.php', 'Product not found.', 'error');
}
if ((int)$product['stock_quantity'] <= 0) {
    redirect_with_message('customer_product.php', 'This item is out of stock.', 'error');
}
if ($qty > (int)$product['stock_quantity']) {
    redirect_with_message('customer_product.php', 'Not enough stock.', 'error');
}

if ($selectedColor === '') {
    $selectedColor = trim((string)($product['color'] ?? ''));
}
if ($selectedSize === '') {
    $selectedSize = trim((string)($product['size'] ?? ''));
}

// Store buy-now item in session (bypasses cart)
$_SESSION['buy_now'] = [
    'product_id'     => $productId,
    'qty'            => $qty,
    'selected_color' => $selectedColor,
    'selected_size'  => $selectedSize,
    'name'           => $product['name'],
    'price'          => (float)$product['price'],
    'image_url'      => $product['image_url'],
    'stock_quantity' => (int)$product['stock_quantity'],
];

header('Location: ../customer_cart.php?buynow=true');
exit;

<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$productId = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 1);
$oldCartKey = $_POST['old_cart_key'] ?? '';

if ($productId <= 0) {
    redirect_with_message('products.php', 'Invalid product.', 'error');
}

if ($qty < 1) {
    $qty = 1;
}

$product = fetch_one(
    $pdo,
    'SELECT * FROM products WHERE id = ? AND is_archived = 0',
    [$productId]
);

if (!$product) {
    redirect_with_message('products.php', 'Invalid product variant.', 'error');
}

$availableStock = (int)($product['stock_quantity'] ?? 0);

if ($availableStock <= 0) {
    redirect_with_message('products.php', 'This item is out of stock.', 'error');
}

$selectedColor = trim((string)($product['color'] ?? ''));
$selectedSize  = trim((string)($product['size'] ?? ''));
$selectedPrice = (float)($product['price'] ?? 0);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cartKey = $productId . '|' . strtolower($selectedColor) . '|' . strtolower($selectedSize);

if ($oldCartKey && $oldCartKey !== $cartKey && isset($_SESSION['cart'][$oldCartKey])) {
    unset($_SESSION['cart'][$oldCartKey]);
}

$currentQty = 0;
if (isset($_SESSION['cart'][$cartKey])) {
    $currentQty = (int)($_SESSION['cart'][$cartKey]['qty'] ?? 0);
}

$newQty = $currentQty + $qty;

if ($newQty > $availableStock) {
    redirect_with_message(
        'products.php',
        'Not enough stock available. Available stock: ' . $availableStock,
        'error'
    );
}

$_SESSION['cart'][$cartKey] = [
    'product_id'      => $productId,
    'selected_color'  => $selectedColor,
    'selected_size'   => $selectedSize,
    'price'           => $selectedPrice,
    'qty'             => $newQty,
];

redirect_with_message('products.php', 'Product added to current order.');
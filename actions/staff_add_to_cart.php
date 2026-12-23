<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: ../login.php?message=' . urlencode('Access denied. Staff only.') . '&type=error&type_tab=staff');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../staff_products.php');
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 0);
$selectedColor = trim((string)($_POST['selected_color'] ?? ''));
$selectedSize = trim((string)($_POST['selected_size'] ?? ''));
$oldCartKey = $_POST['old_cart_key'] ?? '';

if ($productId <= 0 || $qty <= 0) {
    header('Location: ../staff_products.php?message=' . urlencode('Invalid product or quantity.') . '&type=error');
    exit;
}

$product = fetch_one(
    $pdo,
    'SELECT * FROM products WHERE id = ? AND is_archived = 0 LIMIT 1',
    [$productId]
);

if (!$product) {
    header('Location: ../staff_products.php?message=' . urlencode('Product not found.') . '&type=error');
    exit;
}

$availableStock = (int)($product['stock_quantity'] ?? 0);

if ($availableStock <= 0) {
    header('Location: ../staff_products.php?message=' . urlencode('Product is out of stock.') . '&type=error');
    exit;
}

if ($qty > $availableStock) {
    header('Location: ../staff_products.php?message=' . urlencode('Quantity exceeds available stock.') . '&type=error');
    exit;
}

if (!isset($_SESSION['staff_cart']) || !is_array($_SESSION['staff_cart'])) {
    $_SESSION['staff_cart'] = [];
}

$cartKey = $productId . '|' . strtolower($selectedColor) . '|' . strtolower($selectedSize);

if ($oldCartKey && $oldCartKey !== $cartKey && isset($_SESSION['staff_cart'][$oldCartKey])) {
    unset($_SESSION['staff_cart'][$oldCartKey]);
}

if (isset($_SESSION['staff_cart'][$cartKey])) {
    $newQty = (int)$_SESSION['staff_cart'][$cartKey]['qty'] + $qty;

    if ($newQty > $availableStock) {
        header('Location: ../staff_products.php?message=' . urlencode('Total quantity in cart exceeds available stock.') . '&type=error');
        exit;
    }

    $_SESSION['staff_cart'][$cartKey]['qty'] = $newQty;
} else {
    $_SESSION['staff_cart'][$cartKey] = [
        'product_id' => $productId,
        'qty' => $qty,
        'selected_color' => $selectedColor,
        'selected_size' => $selectedSize,
        'price' => (float)$product['price'],
    ];
}

header('Location: ../staff_products.php?message=' . urlencode('Item added to cart.') . '&type=success');
exit;
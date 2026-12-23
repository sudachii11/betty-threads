<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_logged_in() && !isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    echo json_encode(['success' => false, 'message' => 'Access denied. Staff only.']);
    exit;
}

$productId  = (int)($_POST['product_id'] ?? 0);
$qty        = max(1, (int)($_POST['qty'] ?? 1));
$oldCartKey = $_POST['old_cart_key'] ?? '';

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [$productId]);

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product variant not found.']);
    exit;
}

$availableStock = (int)($product['stock_quantity'] ?? 0);
if ($availableStock <= 0) {
    echo json_encode(['success' => false, 'message' => 'This item is out of stock.']);
    exit;
}

$selectedColor = trim((string)($product['color'] ?? ''));
$selectedSize  = trim((string)($product['size'] ?? ''));
$selectedPrice = (float)($product['price'] ?? 0);

if (!isset($_SESSION['staff_cart']) || !is_array($_SESSION['staff_cart'])) {
    $_SESSION['staff_cart'] = [];
}

$cartKey = $productId . '|' . strtolower($selectedColor) . '|' . strtolower($selectedSize);

if ($oldCartKey && $oldCartKey !== $cartKey && isset($_SESSION['staff_cart'][$oldCartKey])) {
    unset($_SESSION['staff_cart'][$oldCartKey]);
}

$currentQty = isset($_SESSION['staff_cart'][$cartKey]) ? (int)($_SESSION['staff_cart'][$cartKey]['qty'] ?? 0) : 0;
$newQty = $currentQty + $qty;

if ($newQty > $availableStock) {
    echo json_encode([
        'success' => false,
        'message' => 'Not enough stock. Max available: ' . $availableStock
    ]);
    exit;
}

$_SESSION['staff_cart'][$cartKey] = [
    'product_id'     => $productId,
    'selected_color' => $selectedColor,
    'selected_size'  => $selectedSize,
    'price'          => $selectedPrice,
    'qty'            => $newQty,
];

// Rebuild staff cart HTML & Totals
$cartSession = $_SESSION['staff_cart'];
$cartItems = [];
$subtotal = 0.0;

if (!empty($cartSession)) {
    $productIds = [];
    foreach ($cartSession as $row) {
        if (!empty($row['product_id'])) $productIds[] = (int)$row['product_id'];
    }
    $productIds = array_values(array_unique(array_filter($productIds)));

    if ($productIds) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $productRows = fetch_all($pdo, "SELECT * FROM products WHERE id IN ($placeholders)", $productIds);
        $productMap = [];
        foreach ($productRows as $p) {
            $productMap[(int)$p['id']] = $p;
        }

        foreach ($cartSession as $key => $row) {
            $pId = (int)($row['product_id'] ?? 0);
            $q = (int)($row['qty'] ?? 0);
            if ($pId <= 0 || $q <= 0 || !isset($productMap[$pId])) continue;

            $pObj = $productMap[$pId];
            $uPrice = (float)$row['price'];
            $lTotal = $uPrice * $q;
            $subtotal += $lTotal;

            $cartItems[] = [
                'cart_key' => $key,
                'id' => $pId,
                'name' => $pObj['name'],
                'image_url' => product_image($pObj['image_url']),
                'price' => $uPrice,
                'cart_qty' => $q,
                'selected_color' => $row['selected_color'] ?? '',
                'selected_size' => $row['selected_size'] ?? '',
                'category' => $pObj['category'] ?? '',
                'line_total' => $lTotal,
                'line_total_formatted' => money($lTotal)
            ];
        }
    }
}

echo json_encode([
    'success' => true,
    'message' => 'Item added to sale.',
    'cartItems' => $cartItems,
    'total' => $subtotal,
    'total_formatted' => money($subtotal)
]);

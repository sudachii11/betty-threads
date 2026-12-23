<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$cartKey = $_POST['cart_key'] ?? '';
$action  = $_POST['action']   ?? ''; // 'plus', 'minus', 'set'
$setQty  = isset($_POST['qty']) ? (int)$_POST['qty'] : null;

if (empty($cartKey) || !isset($_SESSION['cart'][$cartKey])) {
    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
    exit;
}

$productId = (int)($_SESSION['cart'][$cartKey]['product_id'] ?? 0);
$product   = fetch_one($pdo, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
$maxStock  = (int)($product['stock_quantity'] ?? 0);

$cartTotalQty = array_sum(array_column($_SESSION['cart'], 'qty'));

if ($action === 'set' && $setQty !== null) {
    $newQty = max(1, $setQty);
    if ($maxStock > 0 && $newQty > $maxStock) $newQty = $maxStock;
    // No cart total limit for Admin POS
    $_SESSION['cart'][$cartKey]['qty'] = $newQty;
} elseif ($action === 'plus') {
    $currentQty = (int)($_SESSION['cart'][$cartKey]['qty'] ?? 0);
    if ($currentQty < $maxStock) {
        $_SESSION['cart'][$cartKey]['qty'] += 1;
    }
} elseif ($action === 'minus') {
    $_SESSION['cart'][$cartKey]['qty'] -= 1;
    if ($_SESSION['cart'][$cartKey]['qty'] < 1) {
        unset($_SESSION['cart'][$cartKey]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

// Rebuild cart items for sidebar refresh (same shape as ajax_add_to_cart.php)
$cartSession = $_SESSION['cart'] ?? [];
$cartItems   = [];
$subtotal    = 0.0;

if (!empty($cartSession)) {
    $productIds = array_values(array_unique(array_filter(array_map(
        fn($r) => (int)($r['product_id'] ?? 0),
        $cartSession
    ))));

    if ($productIds) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $productRows  = fetch_all($pdo, "SELECT * FROM products WHERE id IN ($placeholders)", $productIds);
        $productMap   = [];
        foreach ($productRows as $p) {
            $productMap[(int)$p['id']] = $p;
        }

        foreach ($cartSession as $key => $row) {
            $pId = (int)($row['product_id'] ?? 0);
            $q   = (int)($row['qty'] ?? 0);
            if ($pId <= 0 || $q <= 0 || !isset($productMap[$pId])) continue;

            $pObj   = $productMap[$pId];
            $uPrice = (float)$row['price'];
            $lTotal = $uPrice * $q;
            $subtotal += $lTotal;

            $cartItems[] = [
                'cart_key'        => $key,
                'id'              => $pId,
                'name'            => $pObj['name'],
                'image_url'       => product_image($pObj['image_url']),
                'price'           => $uPrice,
                'cart_qty'        => $q,
                'selected_color'  => $row['selected_color'] ?? '',
                'selected_size'   => $row['selected_size']  ?? '',
                'category'        => $pObj['category'] ?? '',
                'line_total'      => $lTotal,
                'line_total_formatted' => money($lTotal),
            ];
        }
    }
}

echo json_encode([
    'success'         => true,
    'cartItems'       => $cartItems,
    'total'           => $subtotal,
    'total_formatted' => money($subtotal),
]);

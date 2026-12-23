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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$cartKey = trim($_POST['cart_key'] ?? '');

if ($cartKey === '' || !isset($_SESSION['cart'][$cartKey])) {
    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
    exit;
}

unset($_SESSION['cart'][$cartKey]);

// Rebuild cart items and totals for sidebar refresh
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
            $uPrice = (float)($row['price'] ?? $pObj['price']);
            $lTotal = $uPrice * $q;
            $subtotal += $lTotal;

            $cartItems[] = [
                'cart_key'             => $key,
                'id'                   => $pId,
                'name'                 => $pObj['name'],
                'image_url'            => product_image($pObj['image_url']),
                'price'                => $uPrice,
                'cart_qty'             => $q,
                'selected_color'       => $row['selected_color'] ?? '',
                'selected_size'        => $row['selected_size']  ?? '',
                'category'             => $pObj['category'] ?? '',
                'line_total'           => $lTotal,
                'line_total_formatted' => money($lTotal),
            ];
        }
    }
}

echo json_encode([
    'success'         => true,
    'message'         => 'Item removed from sale.',
    'cartItems'       => $cartItems,
    'total'           => $subtotal,
    'total_formatted' => money($subtotal),
]);

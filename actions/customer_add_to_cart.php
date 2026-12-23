<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

// Detect AJAX early so all error paths can return JSON
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied. Customer only.']);
        exit;
    }
    redirect_with_message('login.php?type_tab=customer', 'Access denied. Customer only.', 'error');
}

$customerId = (int)($_SESSION['user']['id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 1);
$selectedColor = trim($_POST['selected_color'] ?? '');
$selectedSize = trim($_POST['selected_size'] ?? '');
$redirect = trim($_POST['redirect'] ?? 'customer_cart.php');

if ($customerId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please log in first.']);
        exit;
    }
    redirect_with_message('login.php?type_tab=customer', 'Please log in first.', 'error');
}

if ($productId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid product selected.']);
        exit;
    }
    redirect_with_message('customer_product.php', 'Invalid product.', 'error');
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
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'This product is no longer available.']);
        exit;
    }
    redirect_with_message('customer_product.php', 'Invalid product.', 'error');
}

$availableStock = (int)($product['stock_quantity'] ?? 0);

if ($availableStock <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'This item is currently out of stock.']);
        exit;
    }
    redirect_with_message('customer_product.php', 'This item is out of stock.', 'error');
}

if ($selectedColor === '') {
    $selectedColor = trim((string)($product['color'] ?? ''));
}

if ($selectedSize === '') {
    $selectedSize = trim((string)($product['size'] ?? ''));
}

$existing = fetch_one(
    $pdo,
    "SELECT id, qty
     FROM cart_items
     WHERE customer_id = ?
       AND product_id = ?
       AND selected_color = ?
       AND selected_size = ?
     LIMIT 1",
    [$customerId, $productId, $selectedColor, $selectedSize]
);

const CART_LIMIT = 100;

$currentQty = (int)($existing['qty'] ?? 0);
$newQty = $currentQty + $qty;
$remaining = $availableStock - $currentQty;

if ($newQty > $availableStock) {
    if ($remaining <= 0) {
        $msg = "You already have {$currentQty} in your cart which is the maximum available stock ({$availableStock}). No more can be added.";
    } else {
        $msg = "You already have {$currentQty} in your cart. Only {$remaining} more can be added (available stock: {$availableStock}).";
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $msg,
            'in_cart' => $currentQty,
            'requested' => $qty,
            'available_stock' => $availableStock,
            'remaining' => $remaining
        ]);
        exit;
    }
    redirect_with_message('customer_product.php', $msg, 'error');
}

// Enforce cart total limit of 100 items
$totalInCart = (int)(fetch_one($pdo, "SELECT SUM(qty) as total FROM cart_items WHERE customer_id = ?", [$customerId])['total'] ?? 0);
$addingNet = $qty - $currentQty; // net new items being added (0 if just updating existing)
// For a new item: addingNet = qty. For existing item: we're replacing currentQty with newQty, net = qty.
$projectedTotal = $totalInCart - $currentQty + $newQty;
if ($projectedTotal > CART_LIMIT) {
    $canAdd = max(0, CART_LIMIT - ($totalInCart - $currentQty));
    if ($canAdd <= 0) {
        $msg = "Your cart is at the maximum limit of " . CART_LIMIT . " items. Please remove some items before adding more.";
    } else {
        $msg = "Adding {$qty} item(s) would exceed the cart limit of " . CART_LIMIT . " items. You can only add {$canAdd} more item(s).";
    }
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg, 'cart_limit' => CART_LIMIT]);
        exit;
    }
    redirect_with_message('customer_product.php', $msg, 'error');
}

if ($existing) {
    $stmt = $pdo->prepare("UPDATE cart_items SET qty = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newQty, $existing['id']]);
} else {
    $stmt = $pdo->prepare(
        "INSERT INTO cart_items (customer_id, product_id, qty, selected_color, selected_size)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$customerId, $productId, $qty, $selectedColor, $selectedSize]);
}

if ($isAjax) {
    header('Content-Type: application/json');
    $cartCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM cart_items WHERE customer_id = ?", [$customerId])['total'] ?? 0;
    echo json_encode(['success' => true, 'message' => 'Product added to cart successfully.', 'cart_count' => (int)$cartCount]);
    exit;
}

$allowedRedirects = ['customer_product.php', 'customer_cart.php', 'homepage.php', 'customer_cart.php?checkout=true'];

if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = 'customer_cart.php';
}

redirect_with_message($redirect, 'Product added to cart successfully.');
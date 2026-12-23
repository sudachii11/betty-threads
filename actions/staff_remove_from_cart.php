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

$cartKey = (string)($_POST['cart_key'] ?? '');
$reason = trim((string)($_POST['reason'] ?? ''));
if ($reason === '') {
    $reason = 'Item removed by staff';
}

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);

if ($cartKey !== '' && isset($_SESSION['staff_cart'][$cartKey])) {
    $item = $_SESSION['staff_cart'][$cartKey];
    $productId = (int)($item['product_id'] ?? 0);
    $qty = (int)($item['qty'] ?? 1);

    // Fetch product name for rich logging
    $productName = 'Item #' . $productId;
    if ($productId > 0) {
        $prod = fetch_one($pdo, 'SELECT name FROM products WHERE id = ?', [$productId]);
        if (!empty($prod['name'])) {
            $productName = $prod['name'];
        }
    }

    $variantParts = [];
    if (!empty($item['selected_color'])) $variantParts[] = $item['selected_color'];
    if (!empty($item['selected_size'])) $variantParts[] = $item['selected_size'];
    $variantStr = !empty($variantParts) ? ' (' . implode(', ', $variantParts) . ')' : '';

    // Record action in existing Activity Log
    $logTitle = 'Item Voided';
    $logDetails = "Staff voided {$qty}x {$productName}{$variantStr} from current sale. Reason: {$reason}";
    log_activity($pdo, $logTitle, $logDetails, 'delete');

    // Remove from cart
    unset($_SESSION['staff_cart'][$cartKey]);

    if ($isAjax) {
        $cartSession = $_SESSION['staff_cart'] ?? [];
        $cartItems = [];
        $subtotal = 0.0;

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
                        'cart_key'             => $key,
                        'id'                   => $pId,
                        'name'                 => $pObj['name'],
                        'image_url'            => product_image($pObj['image_url']),
                        'price'                => $uPrice,
                        'cart_qty'             => $q,
                        'selected_color'       => $row['selected_color'] ?? '',
                        'selected_size'        => $row['selected_size']  ?? '',
                        'category'             => $pObj['category']      ?? '',
                        'line_total'           => $lTotal,
                        'line_total_formatted' => money($lTotal),
                    ];
                }
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success'         => true,
            'message'         => "Voided {$qty}x {$productName} from current sale.",
            'cartItems'       => $cartItems,
            'total'           => $subtotal,
            'total_formatted' => money($subtotal),
        ]);
        exit;
    }

    header('Location: ../staff_products.php?message=' . urlencode("Voided {$qty}x {$productName} from current sale.") . '&type=success');
    exit;
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
    exit;
}

header('Location: ../staff_products.php');
exit;
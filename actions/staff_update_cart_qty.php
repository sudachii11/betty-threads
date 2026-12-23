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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartKey = $_POST['cart_key'] ?? '';
    $action = $_POST['action'] ?? ''; // 'plus', 'minus', or 'set'

    if (!empty($cartKey) && isset($_SESSION['staff_cart'][$cartKey])) {
        $productId = (int)($_SESSION['staff_cart'][$cartKey]['product_id'] ?? 0);
        $product = fetch_one($pdo, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
        $maxStock = (int)($product['stock_quantity'] ?? 0);

        if ($action === 'set') {
            $newQty = (int)($_POST['qty'] ?? 1);
            if ($newQty < 1) $newQty = 1;
            if ($maxStock > 0 && $newQty > $maxStock) $newQty = $maxStock;
            $_SESSION['staff_cart'][$cartKey]['qty'] = $newQty;
        } elseif ($action === 'plus') {
            if ($maxStock <= 0 || $_SESSION['staff_cart'][$cartKey]['qty'] < $maxStock) {
                $_SESSION['staff_cart'][$cartKey]['qty'] += 1;
            }
        } elseif ($action === 'minus') {
            if ($_SESSION['staff_cart'][$cartKey]['qty'] > 1) {
                $_SESSION['staff_cart'][$cartKey]['qty'] -= 1;
            }
        }
    }
}

header('Location: ../staff_products.php');
exit;
?>

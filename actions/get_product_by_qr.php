<?php
require_once '../config/database.php';
header('Content-Type: application/json');

require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_logged_in() && !isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$code = trim($_GET['code'] ?? '');

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'No QR / Product code provided.']);
    exit;
}

// Search by product_id_code, item_code, or product ID
$product = fetch_one($pdo, '
    SELECT * FROM products 
    WHERE is_archived = 0 
      AND (product_id_code = ? OR item_code = ? OR sku = ? OR id = ?)
    LIMIT 1
', [$code, $code, $code, is_numeric($code) ? (int)$code : 0]);

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found for code: ' . $code]);
    exit;
}

echo json_encode([
    'success' => true,
    'product' => [
        'id' => (int)$product['id'],
        'name' => $product['name'],
        'product_id_code' => $product['product_id_code'],
        'item_code' => $product['item_code'],
        'sku' => $product['sku'],
        'category' => $product['category'],
        'product_type' => $product['product_type'] ?? '',
        'color' => $product['color'],
        'size' => $product['size'],
        'details' => $product['details'] ?? '',
        'price' => (float)$product['price'],
        'cost_price' => (float)($product['cost_price'] ?? 0),
        'stock_quantity' => (int)$product['stock_quantity'],
        'max_stock' => (int)($product['max_stock'] ?? 100),
        'status' => stock_status($product),
        'status_badge' => status_badge(stock_status($product)),
        'image_url' => product_image($product['image_url']),
    ]
]);

<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Fetch all non-archived products that have stock
    $products = fetch_all($pdo, "
        SELECT id, name, color, size, stock_quantity, price 
        FROM products 
        WHERE is_archived = 0 AND stock_quantity > 0
        ORDER BY name ASC, color ASC, size ASC
    ");

    echo json_encode(['success' => true, 'products' => $products]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

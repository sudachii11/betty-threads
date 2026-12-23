<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$saleCode = $_GET['sale_code'] ?? '';

if (!$saleCode) {
    echo json_encode(['success' => false, 'message' => 'Sale code required']);
    exit;
}

try {
    $items = fetch_all($pdo, "
        SELECT s.id AS sale_item_id, s.product_id, s.quantity, p.name, p.category, p.color, p.size, s.unit_price, s.status
        FROM sales s 
        JOIN products p ON s.product_id = p.id 
        WHERE s.sale_code = ? AND s.status != 'Exchanged'
    ", [$saleCode]);

    echo json_encode(['success' => true, 'items' => $items]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

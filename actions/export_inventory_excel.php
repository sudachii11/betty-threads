<?php
/**
 * Export current inventory as a genuine, clean CSV file.
 * Compatible with all versions of Microsoft Excel, LibreOffice, and Google Sheets.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if (!in_array($userType, ['admin', 'staff'], true)) {
    http_response_code(403);
    die('Access denied.');
}

$stmt = $pdo->query("
    SELECT 
        id,
        product_id_code,
        item_code,
        sku,
        name,
        category,
        color,
        size,
        details,
        cost_price,
        price,
        stock_quantity,
        max_stock,
        is_archived
    FROM products
    ORDER BY is_archived ASC, id ASC
");

$filename = 'inventory_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$fp = fopen('php://output', 'w');

// UTF-8 BOM so Microsoft Excel automatically recognizes UTF-8 encoding
fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Header columns
fputcsv($fp, [
    'ID',
    'Product Code',
    'Item Code',
    'SKU',
    'Product Name',
    'Category',
    'Color',
    'Size',
    'Details',
    'Cost Price',
    'Selling Price',
    'Stock Quantity',
    'Max Stock',
    'Stock Status',
    'Archived'
]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $stockQty = (int)($row['stock_quantity'] ?? 0);
    $maxStock = max(1, (int)($row['max_stock'] ?? 100));
    $status = stock_status([
        'stock_quantity' => $stockQty,
        'max_stock' => $maxStock
    ]);

    fputcsv($fp, [
        (int)$row['id'],
        (string)($row['product_id_code'] ?? ''),
        (string)($row['item_code'] ?? ''),
        (string)($row['sku'] ?? ''),
        (string)($row['name'] ?? ''),
        (string)($row['category'] ?? ''),
        (string)($row['color'] ?? ''),
        (string)($row['size'] ?? ''),
        (string)($row['details'] ?? ''),
        number_format((float)($row['cost_price'] ?? 0), 2, '.', ''),
        number_format((float)($row['price'] ?? 0), 2, '.', ''),
        $stockQty,
        $maxStock,
        $status,
        !empty($row['is_archived']) ? 'Yes' : 'No'
    ]);
}

fclose($fp);
exit;

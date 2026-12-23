<?php
/**
 * Export current inventory products as a clean Excel/CSV template specifically formatted
 * for importing damaged items.
 *
 * Compatible with Microsoft Excel, LibreOffice, and Google Sheets.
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
        stock_quantity,
        price
    FROM products
    WHERE is_archived = 0
    ORDER BY category ASC, name ASC, id ASC
");

$filename = 'damaged_import_template_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$fp = fopen('php://output', 'w');

// UTF-8 BOM so Microsoft Excel automatically recognizes UTF-8 encoding
fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Header columns
fputcsv($fp, [
    'Product ID',
    'Product Code',
    'Product Name',
    'Category',
    'Variation / Color',
    'Size',
    'Current Stock',
    'Damaged Quantity',
    'Damage Condition',
    'Damage Description / Reason',
    'Inventory Status',
    'Delivery Source'
]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $hasColor = !empty($row['color']) && $row['color'] !== 'N/A' && $row['color'] !== '—';
    $hasSize = !empty($row['size']) && $row['size'] !== 'N/A' && $row['size'] !== '—';
    $catLower = strtolower((string)$row['category']);

    if ($catLower === 'supplies') {
        $variation = $hasSize ? $row['size'] : ($hasColor ? $row['color'] : '');
    } elseif ($hasColor && $hasSize) {
        $variation = $row['color'] . ' / ' . $row['size'];
    } elseif ($hasColor) {
        $variation = $row['color'];
    } elseif ($hasSize) {
        $variation = $row['size'];
    } else {
        $variation = '';
    }

    fputcsv($fp, [
        $row['id'],
        $row['product_id_code'] ?: ($row['item_code'] ?: ''),
        $row['name'],
        $row['category'],
        $variation,
        $hasSize ? $row['size'] : '',
        (int)$row['stock_quantity'],
        '', // Damaged Quantity - left blank for user to fill
        '', // Damage Condition - e.g. Torn / Cut, Slight Stain, Crushed Packaging, Defective / Broken
        '', // Description / Reason - user explanation
        'In Inventory', // Inventory Status: 'In Inventory' or 'Not Yet in Inventory'
        '' // Delivery Source (optional, for newly delivered shipments)
    ]);
}

fclose($fp);
exit;


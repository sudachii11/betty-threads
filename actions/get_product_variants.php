<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$name = trim($_GET['name'] ?? '');
$category = trim($_GET['category'] ?? '');

if ($name === '') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Missing product name.'
    ]);
    exit;
}

$availableOnly = !empty($_GET['available_only']);
$stockCondition = $availableOnly ? ' AND stock_quantity > 0 ' : '';

if ($category !== '') {
    $variants = fetch_all(
        $pdo,
        "SELECT id, name, category, color, size, stock_quantity, price, image_url
         FROM products
         WHERE is_archived = 0
           {$stockCondition}
           AND name = ?
           AND category = ?
         ORDER BY id ASC",
        [$name, $category]
    );
} else {
    $variants = [];
}

if (empty($variants)) {
    $variants = fetch_all(
        $pdo,
        "SELECT id, name, category, color, size, stock_quantity, price, image_url
         FROM products
         WHERE is_archived = 0
           {$stockCondition}
           AND name = ?
         ORDER BY id ASC",
        [$name]
    );
}

if (!$variants) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'No product variants found.'
    ]);
    exit;
}

$colors = [];
$sizes = [];

foreach ($variants as $variant) {
    $color = trim((string)($variant['color'] ?? ''));
    $size = trim((string)($variant['size'] ?? ''));

    $colorLower = strtolower($color);
    if ($color !== '' && !in_array($colorLower, ['n/a', 'na', 'none'], true) && !in_array($color, $colors, true)) {
        $colors[] = $color;
    }

    $sizeLower = strtolower($size);
    if ($size !== '' && !in_array($sizeLower, ['n/a', 'na', 'none'], true) && !in_array($size, $sizes, true)) {
        $sizes[] = $size;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'variants' => array_map(function ($variant) {
        return [
            'id' => (int)$variant['id'],
            'color' => (string)($variant['color'] ?? ''),
            'size' => (string)($variant['size'] ?? ''),
            'stock_quantity' => (int)($variant['stock_quantity'] ?? 0),
            'price' => (float)($variant['price'] ?? 0),
            'image_url' => (string)($variant['image_url'] ?? ''),
            'image_src' => product_image($variant['image_url'] ?? ''),
        ];
    }, $variants),
    'colors' => array_values($colors),
    'sizes' => array_values($sizes),
]);
exit;
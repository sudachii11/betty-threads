<?php
/**
 * actions/save_product_bulk.php
 * Accepts a JSON payload of product variations and saves each one.
 * Also handles image-only uploads when ?upload=1 is present.
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

header('Content-Type: application/json');

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));

// Allow both admin and verified staff
if ($userType !== 'admin' && empty($_SESSION['staff_add_item_verified'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

// ── Image-only upload sub-request ────────────────────────────────────────────
if (!empty($_GET['upload']) || !empty($_POST['upload_image_only'])) {
    $imageUrl = '';
    if (isset($_FILES['product_image']) && (int)$_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $finfo   = finfo_open(FILEINFO_MIME_TYPE);
        $mime    = finfo_file($finfo, $_FILES['product_image']['tmp_name']);
        finfo_close($finfo);
        if (isset($allowed[$mime]) && ($_FILES['product_image']['size'] ?? 0) <= 5 * 1024 * 1024) {
            $ext       = $allowed[$mime];
            $uploadDir = dirname(__DIR__) . '/uploads/products';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $filename = 'product_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadDir . '/' . $filename)) {
                $imageUrl = 'uploads/products/' . $filename;
            }
        }
    }
    echo json_encode(['success' => true, 'image_url' => $imageUrl]);
    exit;
}

// ── Parse JSON body ──────────────────────────────────────────────────────────
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);


if (!is_array($payload) || empty($payload['variations'])) {
    echo json_encode(['success' => false, 'message' => 'No variation data received.']);
    exit;
}

$variations  = $payload['variations'];
$name        = ucwords(strtolower(trim($payload['name']     ?? '')));
$category    = normalize_category($payload['category']      ?? 'Threads');
$details     = ucfirst(strtolower(trim($payload['details']  ?? '')));
$imageUrl    = trim($payload['image_url'] ?? '');
$returnPage  = trim($payload['return_page'] ?? ($userType === 'staff' ? 'staff_inventory.php' : 'inventory.php'));

if ($name === '' || $category === '') {
    echo json_encode(['success' => false, 'message' => 'Product name and category are required.']);
    exit;
}

// ── Ensure product_type column exists ────────────────────────────────────────
try {
    $cols = fetch_all($pdo, "SHOW COLUMNS FROM products LIKE 'product_type'");
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN product_type VARCHAR(100) DEFAULT ''");
    }
} catch (Throwable $e) {}

// ── Helper: generate next PROD-XXX code ──────────────────────────────────────
function bulk_next_product_id_code(PDO $pdo): string
{
    $row  = fetch_one($pdo, "
        SELECT MAX(CAST(SUBSTRING(product_id_code, 6) AS UNSIGNED)) AS max_num
        FROM products
        WHERE product_id_code LIKE 'PROD-%'
    ");
    $next = (int)($row['max_num'] ?? 0) + 1;
    return 'PROD-' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
}

// ── Helper: generate next item_code ──────────────────────────────────────────
function bulk_next_item_code(PDO $pdo): string
{
    $lastItem = fetch_one($pdo, '
        SELECT item_code FROM products
        ORDER BY CAST(item_code AS UNSIGNED) DESC
        LIMIT 1
    ');
    if ($lastItem && !empty($lastItem['item_code'])) {
        return str_pad((string)(((int)$lastItem['item_code']) + 1), 3, '0', STR_PAD_LEFT);
    }
    return '001';
}

// ── Process each variation ────────────────────────────────────────────────────
$saved   = [];
$skipped = [];

try {
    $pdo->beginTransaction();

    foreach ($variations as $idx => $varRow) {
        $color     = ucwords(strtolower(trim($varRow['color']      ?? '')));
        $size      = trim($varRow['size']       ?? '');
        $price     = min(9999, max(0, (float)($varRow['price']     ?? 0)));
        $costPrice = min(9999, max(0, (float)($varRow['cost_price'] ?? 0)));
        $stock     = min(1000, max(0, (int)($varRow['stock']       ?? 0)));
        $maxStock  = 100;

        if ($color === '') $color = 'N/A';
        if ($size  === '') $size  = 'N/A';

        // Enforce stock cap for Accessories/Supplies
        if (in_array(strtolower($category), ['accessories', 'supplies'])) {
            $stock = min($stock, 100);
        }

        // ── Duplicate check ───────────────────────────────────────────────────
        $dup = fetch_one($pdo,
            "SELECT id FROM products
             WHERE LOWER(name) = LOWER(?)
               AND LOWER(category) = LOWER(?)
               AND LOWER(color) = LOWER(?)
               AND LOWER(size) = LOWER(?)
               AND is_archived = 0",
            [$name, $category, $color, $size]
        );

        if ($dup) {
            $skipped[] = [
                'index'  => $idx,
                'color'  => $color,
                'size'   => $size,
                'reason' => 'Already exists in inventory.'
            ];
            continue;
        }

        // ── Generate codes inside transaction for consistency ─────────────────
        $productIdCode = bulk_next_product_id_code($pdo);
        $itemCode      = bulk_next_item_code($pdo);
        $sku           = 'SKU-' . strtoupper(substr(md5($name . $color . $size . microtime(true)), 0, 8));
        $reorderLevel  = 10;

        $stmt = $pdo->prepare('
            INSERT INTO products (
                name, sku, product_id_code, item_code,
                category, product_type, color, size,
                details, image_url,
                price, cost_price, stock_quantity, max_stock, reorder_level
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $name, $sku, $productIdCode, $itemCode,
            $category, '', $color, $size,
            $details, $imageUrl,
            $price, $costPrice, $stock, $maxStock, $reorderLevel
        ]);

        $newProdId = (int)$pdo->lastInsertId();

        // Link any pre-recorded damaged items that match by name
        try {
            $preDamaged = fetch_all($pdo, "
                SELECT id, stock
                FROM damaged_items
                WHERE inventory_status = 'Not Yet in Inventory'
                  AND product_id IS NULL
                  AND LOWER(TRIM(item_name)) = LOWER(TRIM(?))
            ", [$name]);
            foreach ($preDamaged as $pdRow) {
                $pdo->prepare("UPDATE damaged_items SET product_id = ? WHERE id = ?")
                    ->execute([$newProdId, (int)$pdRow['id']]);
            }
        } catch (Throwable $ignored) {}

        $saved[] = [
            'index'           => $idx,
            'id'              => $newProdId,
            'product_id_code' => $productIdCode,
            'color'           => $color,
            'size'            => $size,
        ];
    }

    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}

// ── Activity log ──────────────────────────────────────────────────────────────
if (!empty($saved)) {
    $count = count($saved);
    log_activity($pdo,
        'Bulk Product Add',
        "{$userType} bulk-added {$count} variation(s) of \"{$name}\" to inventory.",
        'inventory_2'
    );
}

echo json_encode([
    'success'      => true,
    'saved'        => count($saved),
    'skipped'      => count($skipped),
    'savedItems'   => $saved,
    'skippedItems' => $skipped,
    'message'      => count($saved) . ' variation(s) saved' .
                      (count($skipped) ? ', ' . count($skipped) . ' skipped (already exist).' : '.'),
    'return_page'  => $returnPage,
]);

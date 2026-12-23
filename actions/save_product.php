<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);

if ($userType !== 'admin' && empty($_SESSION['staff_add_item_verified'])) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
    redirect_with_message('inventory.php', 'Access denied.', 'error');
}

$returnPage = trim($_POST['return_page'] ?? 'inventory.php');
if ($returnPage === '') {
    $returnPage = 'inventory.php';
}

$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
$name = ucwords(strtolower(trim($_POST['name'] ?? '')));
$category = normalize_category($_POST['category'] ?? 'Threads');
$color = ucwords(strtolower(trim($_POST['color'] ?? '')));
$size = trim($_POST['size'] ?? '');
$details = ucfirst(strtolower(trim($_POST['details'] ?? '')));
$existingImageUrl = trim($_POST['existing_image_url'] ?? '');
$price = isset($_POST['price']) ? min(1000, max(0, (float)$_POST['price'])) : null;
$costPrice = isset($_POST['cost_price']) ? min(1000, max(0, (float)$_POST['cost_price'])) : null;
$stock = isset($_POST['stock_quantity']) ? min(1000, max(0, (int)$_POST['stock_quantity'])) : null;
$maxStock = isset($_POST['max_stock']) ? min(1000, max(1, (int)$_POST['max_stock'])) : null;

// Enforce initial stock limit of 100 for Accessories and Supplies
if ($stock !== null && in_array(strtolower($category), ['accessories', 'supplies'])) {
    $stock = min($stock, 100);
}

$productType = ucwords(strtolower(trim($_POST['product_type'] ?? $_POST['item_type'] ?? '')));

// Ensure product_type column exists in products table
try {
    $cols = fetch_all($pdo, "SHOW COLUMNS FROM products LIKE 'product_type'");
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN product_type VARCHAR(100) DEFAULT ''");
    }
} catch (Throwable $e) {}

// Auto-save new Product Type into inventory_options if not exists
if ($productType !== '') {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_options (
            id INT AUTO_INCREMENT PRIMARY KEY,
            option_type VARCHAR(50) NOT NULL,
            option_value VARCHAR(100) NOT NULL,
            category_name VARCHAR(100) DEFAULT 'All Categories',
            item_type VARCHAR(100) DEFAULT 'All',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $checkType = fetch_one($pdo, "SELECT id FROM inventory_options WHERE option_type = 'type' AND LOWER(option_value) = LOWER(?) LIMIT 1", [$productType]);
        if (!$checkType) {
            $stmtType = $pdo->prepare("INSERT INTO inventory_options (option_type, option_value, category_name, item_type) VALUES ('type', ?, ?, ?)");
            $stmtType->execute([$productType, $category, 'Threads']);
        }
    } catch (Throwable $e) {}
}

if ($color === '') {
    $color = 'N/A';
}

if ($size === '') {
    $size = 'N/A';
}

if ($name === '' || $category === '') {
    redirect_with_message($returnPage, 'Please complete all required product fields.', 'error');
}

// Check if product already exists
$dupSql = "SELECT id FROM products WHERE LOWER(name) = LOWER(?) AND LOWER(category) = LOWER(?) AND LOWER(color) = LOWER(?) AND LOWER(size) = LOWER(?) AND is_archived = 0";
$dupParams = [$name, $category, $color, $size];

if ($id) {
    $dupSql .= " AND id != ?";
    $dupParams[] = $id;
}

$duplicate = fetch_one($pdo, $dupSql, $dupParams);
if ($duplicate) {
    redirect_with_message($returnPage, 'product already exist', 'error');
}

function upload_product_image(array $file, string $existingImageUrl = ''): string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingImageUrl;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMimeTypes[$mimeType])) {
        throw new RuntimeException('Invalid image type. Only JPG, PNG, GIF, and WEBP are allowed.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image must be 5MB or less.');
    }

    $extension = $allowedMimeTypes[$mimeType];
    $uploadDir = dirname(__DIR__) . '/uploads/products';

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Failed to create upload folder.');
        }
    }

    $filename = 'product_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Failed to save uploaded image.');
    }

    return 'uploads/products/' . $filename;
}

function generate_product_id_code(PDO $pdo): string
{
    // Use MAX of the numeric suffix so deletions never cause a duplicate code
    $row = fetch_one($pdo, "
        SELECT MAX(CAST(SUBSTRING(product_id_code, 6) AS UNSIGNED)) AS max_num
        FROM products
        WHERE product_id_code LIKE 'PROD-%'
    ");

    $next = (int)($row['max_num'] ?? 0) + 1;

    return 'PROD-' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
}

$imageUrl = $existingImageUrl;
$hasUpload = isset($_FILES['product_image']) && (int)($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

try {
    if ($hasUpload) {
        $imageUrl = upload_product_image($_FILES['product_image'], $existingImageUrl);
    }

    $sku = 'SKU-' . strtoupper(substr(md5($name . microtime(true)), 0, 8));

    if ($id) {
        $oldProduct = fetch_one($pdo, 'SELECT * FROM products WHERE id = ?', [$id]);

        if (!$oldProduct) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Product not found.']);
                exit;
            }
            redirect_with_message($returnPage, 'Product not found.', 'error');
        }

        if (!$hasUpload) {
            $imageUrl = $existingImageUrl !== '' ? $existingImageUrl : (string)($oldProduct['image_url'] ?? '');
        }

        $price = $price !== null ? $price : (float)($oldProduct['price'] ?? 0);
        $costPrice = $costPrice !== null ? $costPrice : (float)($oldProduct['cost_price'] ?? 0);
        $stock = $stock !== null ? $stock : (int)($oldProduct['stock_quantity'] ?? 0);
        $maxStock = $maxStock !== null ? $maxStock : (int)($oldProduct['max_stock'] ?? 100);

        $stmt = $pdo->prepare('
            UPDATE products
            SET name = ?, sku = ?, category = ?, product_type = ?, color = ?, size = ?, details = ?, image_url = ?, price = ?, cost_price = ?, stock_quantity = ?, max_stock = ?
            WHERE id = ?
        ');

        $stmt->execute([
            $name,
            $oldProduct['sku'] ?: $sku,
            $category,
            $productType,
            $color,
            $size,
            $details,
            $imageUrl,
            $price,
            $costPrice,
            $stock,
            $maxStock,
            $id
        ]);

        log_activity($pdo, 'Product Updated', 'Admin updated "' . $name . '" inventory details.', 'edit');
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Item updated successfully.',
                'id' => $id,
                'action' => 'update'
            ]);
            exit;
        }
        redirect_with_message($returnPage, 'Item updated successfully.');
    }

    $productIdCode = generate_product_id_code($pdo);

    $lastItem = fetch_one($pdo, '
        SELECT item_code
        FROM products
        ORDER BY CAST(item_code AS UNSIGNED) DESC
        LIMIT 1
    ');

    if ($lastItem && !empty($lastItem['item_code'])) {
        $itemCode = str_pad((string)(((int)$lastItem['item_code']) + 1), 3, '0', STR_PAD_LEFT);
    } else {
        $itemCode = '001';
    }

    $reorderLevel = 10;
    $price = $price !== null ? $price : 0.0;
    $costPrice = $costPrice !== null ? $costPrice : 0.0;
    $stock = $stock !== null ? $stock : 0;
    $maxStock = $maxStock !== null ? $maxStock : 100;

    $stmt = $pdo->prepare('
        INSERT INTO products (
            name,
            sku,
            product_id_code,
            item_code,
            category,
            product_type,
            color,
            size,
            details,
            image_url,
            price,
            cost_price,
            stock_quantity,
            max_stock,
            reorder_level
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');

    $stmt->execute([
        $name,
        $sku,
        $productIdCode,
        $itemCode,
        $category,
        $productType,
        $color,
        $size,
        $details,
        $imageUrl,
        $price,
        $costPrice,
        $stock,
        $maxStock,
        $reorderLevel
    ]);

    $newProdId = (int)$pdo->lastInsertId();

    // Check if there are previously recorded "Not Yet in Inventory" damaged records for this item
    $preDamaged = fetch_all($pdo, "
        SELECT id, stock 
        FROM damaged_items 
        WHERE inventory_status = 'Not Yet in Inventory' 
          AND product_id IS NULL 
          AND LOWER(TRIM(item_name)) = LOWER(TRIM(?))
    ", [$name]);

    if (!empty($preDamaged)) {
        $totalPreDamaged = 0;
        foreach ($preDamaged as $pdRow) {
            $totalPreDamaged += (int)$pdRow['stock'];
            $pdo->prepare("UPDATE damaged_items SET product_id = ? WHERE id = ?")->execute([$newProdId, (int)$pdRow['id']]);
        }
        log_activity($pdo, 'Damaged Record Linked', "Linked {$totalPreDamaged} unit(s) of pre-recorded damaged item to newly created product \"{$name}\" (ID: #{$newProdId}).", 'assignment_late');
    }

    log_activity($pdo, 'Product Added', 'Admin added "' . $name . '" to inventory.', 'inventory_2');
    $successMsg = 'Item added successfully.' . (!empty($preDamaged) ? ' Note: ' . $totalPreDamaged . ' previously recorded damaged units were linked.' : '');

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $successMsg,
            'id' => $newProdId,
            'action' => 'create'
        ]);
        exit;
    }

    redirect_with_message($returnPage, $successMsg);

} catch (Throwable $e) {
    if (!empty($isAjax)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unable to save product: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message($returnPage, 'Unable to save product: ' . $e->getMessage(), 'error');
}
<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$optionType = strtolower(trim($_POST['option_type'] ?? ''));
$optionValue = trim($_POST['option_value'] ?? '');
$categoryName = trim($_POST['category_name'] ?? 'All Categories');
if ($categoryName === '') {
    $categoryName = 'All Categories';
}
$itemType = trim($_POST['item_type'] ?? 'All');
if ($itemType === '') {
    $itemType = 'All';
}

$allowedTypes = ['type', 'color', 'size'];
if (!in_array($optionType, $allowedTypes, true)) {
    redirect_with_message('settings.php?tab=inventory_config', 'Invalid option type specified.', 'error');
}

if ($optionValue === '') {
    redirect_with_message('settings.php?tab=inventory_config', 'Option value cannot be empty.', 'error');
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_options (
        id INT AUTO_INCREMENT PRIMARY KEY,
        option_type VARCHAR(50) NOT NULL,
        option_value VARCHAR(100) NOT NULL,
        category_name VARCHAR(100) DEFAULT 'All Categories',
        item_type VARCHAR(100) DEFAULT 'All',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure category_name column exists
    try {
        $cols = fetch_all($pdo, "SHOW COLUMNS FROM inventory_options LIKE 'category_name'");
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE inventory_options ADD COLUMN category_name VARCHAR(100) DEFAULT 'All Categories'");
        }
    } catch (Throwable $e) {}

    // Ensure item_type column exists
    try {
        $cols = fetch_all($pdo, "SHOW COLUMNS FROM inventory_options LIKE 'item_type'");
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE inventory_options ADD COLUMN item_type VARCHAR(100) DEFAULT 'All'");
        }
    } catch (Throwable $e) {}

    $check = fetch_one($pdo, "SELECT id FROM inventory_options WHERE option_type = ? AND LOWER(option_value) = LOWER(?) AND LOWER(category_name) = LOWER(?) AND LOWER(item_type) = LOWER(?) LIMIT 1", [$optionType, $optionValue, $categoryName, $itemType]);
    if ($check) {
        redirect_with_message('settings.php?tab=inventory_config', '"' . e($optionValue) . '" already exists for ' . e($itemType) . ' in ' . e($categoryName) . '.', 'error');
    }

    $stmt = $pdo->prepare("INSERT INTO inventory_options (option_type, option_value, category_name, item_type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$optionType, $optionValue, $categoryName, $itemType]);

    log_activity($pdo, 'Inventory Option Added', 'Added "' . $optionValue . '" [' . $itemType . '] (' . $categoryName . ') to ' . $optionType . ' presets.', 'tune');
    redirect_with_message('settings.php?tab=inventory_config', 'Preset option added successfully.');
} catch (Throwable $e) {
    redirect_with_message('settings.php?tab=inventory_config', 'Failed to add option.', 'error');
}

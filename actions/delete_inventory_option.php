<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect_with_message('settings.php?tab=inventory_config', 'Invalid option ID.', 'error');
}

try {
    $option = fetch_one($pdo, "SELECT * FROM inventory_options WHERE id = ?", [$id]);
    if ($option) {
        $stmt = $pdo->prepare("DELETE FROM inventory_options WHERE id = ?");
        $stmt->execute([$id]);
        log_activity($pdo, 'Inventory Option Removed', 'Removed "' . $option['option_value'] . '" from ' . $option['option_type'] . ' presets in Settings.', 'tune');
    }
    redirect_with_message('settings.php?tab=inventory_config', 'Preset option removed successfully.');
} catch (Throwable $e) {
    redirect_with_message('settings.php?tab=inventory_config', 'Failed to remove option.', 'error');
}

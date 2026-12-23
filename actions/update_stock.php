<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();
$id = (int)($_POST['id'] ?? 0);
$stock = max(0, (int)($_POST['stock_quantity'] ?? 0));
$stmt = $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?');
$stmt->execute([$stock, $id]);
redirect_with_message('inventory.php', 'Inventory updated successfully.');

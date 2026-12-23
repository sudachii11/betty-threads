<?php
require_once 'config/database.php';

try {
    $pdo->exec("ALTER TABLE products ADD COLUMN cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER price");
    echo "Successfully added cost_price column to products table.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

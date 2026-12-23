<?php
require 'config/database.php';
try {
    $pdo->exec('ALTER TABLE users ADD COLUMN system_id VARCHAR(50) NULL AFTER id');
    echo 'Added system_id column.';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}

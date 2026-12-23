<?php
require_once 'config/database.php';

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN session_token VARCHAR(255) NULL DEFAULT NULL");
    echo "Added session_token successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column session_token already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

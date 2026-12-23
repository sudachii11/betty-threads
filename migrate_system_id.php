<?php
require 'config/database.php';
try {
    $pdo->exec("UPDATE users SET system_id = username WHERE username LIKE 'BTS%' OR username LIKE 'BTA%'");
    echo 'Migrated system_id.';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}

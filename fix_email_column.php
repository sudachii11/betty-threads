<?php
require 'config/database.php';
try {
    // Drop the old index if it was forcing uniqueness on empty strings? 
    // Actually, UNIQUE indexes in MySQL allow multiple NULLs, but NOT multiple empty strings.
    $pdo->exec('ALTER TABLE users MODIFY email VARCHAR(120) NULL DEFAULT NULL');
    $pdo->exec("UPDATE users SET email = NULL WHERE email = ''");
    echo 'Email column made nullable and empty strings converted to NULL.';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}

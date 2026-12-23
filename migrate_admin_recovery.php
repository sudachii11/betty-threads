<?php
require_once 'config/database.php';

echo "Running migrations for Admin Backup/Recovery Email...\n";

try {
    // 1. Check and add columns to users table
    $userCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('backup_email', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN backup_email VARCHAR(120) NULL AFTER email");
        echo "Added column 'backup_email' to users table.\n";
    } else {
        echo "Column 'backup_email' already exists.\n";
    }

    if (!in_array('backup_email_verified', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN backup_email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER backup_email");
        echo "Added column 'backup_email_verified' to users table.\n";
    } else {
        echo "Column 'backup_email_verified' already exists.\n";
    }

    if (!in_array('backup_email_verified_at', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN backup_email_verified_at DATETIME NULL AFTER backup_email_verified");
        echo "Added column 'backup_email_verified_at' to users table.\n";
    } else {
        echo "Column 'backup_email_verified_at' already exists.\n";
    }

    // 2. Create admin_recovery_tokens table
    $sqlRecovery = "
    CREATE TABLE IF NOT EXISTS admin_recovery_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash VARCHAR(64) NOT NULL,
        otp_code VARCHAR(10) NOT NULL,
        backup_email VARCHAR(120) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_token_hash (token_hash),
        INDEX idx_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sqlRecovery);
    echo "Table 'admin_recovery_tokens' ensured.\n";

    // 3. Create backup_email_verification_otps table
    $sqlVerification = "
    CREATE TABLE IF NOT EXISTS backup_email_verifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        backup_email VARCHAR(120) NOT NULL,
        otp_code VARCHAR(10) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user (user_id),
        INDEX idx_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sqlVerification);
    echo "Table 'backup_email_verifications' ensured.\n";

    // 4. Ensure audit_logs table exists
    $sqlAudit = "
    CREATE TABLE IF NOT EXISTS audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        event_type VARCHAR(100) NOT NULL,
        action TEXT NOT NULL,
        reason TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user (user_id),
        INDEX idx_event (event_type),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sqlAudit);
    echo "Table 'audit_logs' ensured.\n";

    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

<?php
// One-time execution script to update Lead Admin email in the database
require_once __DIR__ . '/config/database.php';

try {
    // 1. Update user with email 'capstoneproject289@gmail.com'
    $stmt1 = $pdo->prepare("UPDATE users SET email = 'adminbettythread@gmail.com' WHERE LOWER(TRIM(email)) = 'capstoneproject289@gmail.com'");
    $stmt1->execute();
    $updated1 = $stmt1->rowCount();

    // 2. Also check if business settings has this email
    $stmt2 = $pdo->prepare("UPDATE system_settings SET setting_value = 'adminbettythread@gmail.com' WHERE setting_value = 'capstoneproject289@gmail.com'");
    $stmt2->execute();
    $updated2 = $stmt2->rowCount();

    // 3. Update session if currently logged in with old email
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['user']['email']) && strtolower(trim($_SESSION['user']['email'])) === 'capstoneproject289@gmail.com') {
        $_SESSION['user']['email'] = 'adminbettythread@gmail.com';
    }

    echo "<div style='font-family:sans-serif; padding:20px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; border-radius:8px; max-width:600px; margin:40px auto;'>";
    echo "<h3 style='margin-top:0;'>Success!</h3>";
    echo "<p>Lead Admin email has been updated to <strong>adminbettythread@gmail.com</strong> in the database (Rows updated: {$updated1}).</p>";
    echo "<p><a href='settings.php' style='display:inline-block; padding:8px 16px; background:#16a34a; color:#fff; text-decoration:none; border-radius:6px; font-weight:600;'>Return to Settings</a></p>";
    echo "</div>";
} catch (Throwable $e) {
    echo "Error updating email: " . htmlspecialchars($e->getMessage());
}


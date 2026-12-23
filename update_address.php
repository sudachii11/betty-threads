<?php
require 'config/database.php';
$stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
$stmt->execute(['National Road, Barangay Muzon, T.R.', 'business_address']);
if ($stmt->rowCount() == 0) {
    // maybe it doesn't exist yet, insert it
    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
    $stmt->execute(['business_address', 'National Road, Barangay Muzon, T.R.']);
}
echo "Updated address successfully.";

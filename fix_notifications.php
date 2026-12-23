<?php
require_once 'config/database.php';

// Find all notifications with target_role = 'all'
$stmt = $pdo->query("SELECT * FROM system_notifications WHERE target_role = 'all'");
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($notifications as $n) {
    // Insert for admin
    $stmtAdmin = $pdo->prepare("INSERT INTO system_notifications (target_role, title, message, type, related_id, is_read, created_at) VALUES ('admin', ?, ?, ?, ?, ?, ?)");
    $stmtAdmin->execute([$n['title'], $n['message'], $n['type'], $n['related_id'], $n['is_read'], $n['created_at']]);

    // Insert for staff
    $stmtStaff = $pdo->prepare("INSERT INTO system_notifications (target_role, title, message, type, related_id, is_read, created_at) VALUES ('staff', ?, ?, ?, ?, ?, ?)");
    $stmtStaff->execute([$n['title'], $n['message'], $n['type'], $n['related_id'], $n['is_read'], $n['created_at']]);

    // Delete the original
    $pdo->prepare("DELETE FROM system_notifications WHERE id = ?")->execute([$n['id']]);
}

echo "Migration completed successfully.";

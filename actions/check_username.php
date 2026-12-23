<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$username = trim($_GET['username'] ?? '');

if (empty($username)) {
    echo json_encode(['success' => false, 'message' => 'Username cannot be empty.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE LOWER(TRIM(username)) = LOWER(?)");
    $stmt->execute([$username]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        echo json_encode(['success' => true, 'available' => false]);
    } else {
        echo json_encode(['success' => true, 'available' => true]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
?>

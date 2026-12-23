<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || (($_SESSION['user_type'] ?? '') !== 'customer')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user = current_user();
$userId = (int)($user['id'] ?? 0);

if ($userId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid customer ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT phone FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $phone = $stmt->fetchColumn();

    $phoneStr = ($phone !== false && $phone !== null) ? trim((string)$phone) : '';

    echo json_encode([
        'success' => true,
        'phone' => $phoneStr
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}

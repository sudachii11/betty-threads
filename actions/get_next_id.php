<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user']) || strtolower($_SESSION['user']['user_type'] ?? '') !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$type = strtolower(trim($_GET['type'] ?? 'staff'));
$prefix = $type === 'admin' ? 'BTA' : 'BTS';

$stmt = $pdo->prepare("SELECT system_id FROM users WHERE system_id LIKE ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$prefix . '%']);
$last = $stmt->fetchColumn();

if ($last) {
    $lastNum = (int) substr($last, strlen($prefix));
    $newNum  = $lastNum + 1;
} else {
    $newNum = 1;
}

echo json_encode([
    'system_id' => $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT),
    'prefix'   => $prefix,
]);

<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$ref = trim($_GET['reference_no'] ?? '');
$currentTxId = (int)($_GET['exclude_tx_id'] ?? 0);

if (empty($ref)) {
    echo json_encode(['success' => false, 'message' => 'Reference number is empty.']);
    exit;
}

try {
    // Check if reference number exists in active/valid transactions (excluding Rejected)
    $sql = "SELECT id, status FROM transactions 
            WHERE LOWER(TRIM(reference_no)) = LOWER(TRIM(?))
            AND status != 'Rejected'";
    $params = [$ref];

    if ($currentTxId > 0) {
        $sql .= " AND id != ?";
        $params[] = $currentTxId;
    }

    $sql .= " LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        echo json_encode([
            'success' => true,
            'is_duplicate' => true,
            'message' => 'This reference number (' . htmlspecialchars($ref) . ') has already been used for another order. Please provide a new, unused receipt.'
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'is_duplicate' => false,
            'message' => 'Reference number is unique.'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}


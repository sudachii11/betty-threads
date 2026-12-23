<?php
// Forward compatibility / alias for generate_receipt requests
$id = $_GET['id'] ?? $_GET['txn_id'] ?? '';
$saleCode = $_GET['sale_code'] ?? '';

$params = [];
if ($saleCode) {
    $params[] = 'sale_code=' . urlencode($saleCode);
}
if ($id) {
    $params[] = 'id=' . urlencode($id);
}

$query = !empty($params) ? '?' . implode('&', $params) : '';
header("Location: receipt.php" . $query);
exit;

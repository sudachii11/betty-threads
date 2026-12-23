<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

/*
|--------------------------------------------------------------------------
| STAFF ONLY ACCESS
|--------------------------------------------------------------------------
*/
if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: ../login.php');
    exit;
}

$saleId = (int)($_POST['sale_id'] ?? 0);
$status = trim($_POST['status'] ?? 'Pending');

/*
|--------------------------------------------------------------------------
| ALLOWED STATUS VALUES
|--------------------------------------------------------------------------
*/
$allowed = ['Pending', 'In Transit', 'Completed'];

if ($saleId <= 0 || !in_array($status, $allowed, true)) {
    header('Location: ../staff_pickup_delivery.php?message=Invalid request&type=error');
    exit;
}

/*
|--------------------------------------------------------------------------
| UPDATE STATUS
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("UPDATE sales SET status = ? WHERE id = ?");
$stmt->execute([$status, $saleId]);

header('Location: ../staff_pickup_delivery.php?message=Status updated&type=success');
exit;
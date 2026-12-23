<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
       || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied. Customer only.']);
        exit;
    }
    redirect_with_message('../login.php?type_tab=customer', 'Access denied. Customer only.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }
    header('Location: ../customer_dashboard.php');
    exit;
}

$userId = (int)($_SESSION['user']['id'] ?? 0);

if ($userId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please log in first.']);
        exit;
    }
    redirect_with_message('../login.php?type_tab=customer', 'Please log in first.', 'error');
}

$stmt = $pdo->prepare("
    UPDATE users
    SET terms_accepted = 1,
        terms_accepted_at = NOW()
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$userId]);

$_SESSION['user']['terms_accepted'] = 1;

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Terms and conditions accepted successfully.']);
    exit;
}

header('Location: ../customer_dashboard.php');
exit;
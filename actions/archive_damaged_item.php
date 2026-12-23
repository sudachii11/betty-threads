<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE damaged_items SET status = 'Archived' WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Record moved to Archive Bin.']);
            exit;
        }
        redirect_with_message('damaged_inventory.php', 'Record moved to Archive Bin.', 'success');
    } catch (PDOException $e) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error archiving record: ' . $e->getMessage()]);
            exit;
        }
        redirect_with_message('damaged_inventory.php', 'Error archiving record: ' . $e->getMessage(), 'error');
    }
} else {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }
    redirect_with_message('damaged_inventory.php', 'Invalid request.', 'error');
}
?>

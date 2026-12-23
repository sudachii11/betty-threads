<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = current_user();
if (!$user || !is_lead_admin($user)) {
    die('Unauthorized: Only the Lead Admin can delete FAQs.');
}

$id = $_GET['id'] ?? '';

if (empty($id)) {
    header('Location: ../settings.php?tab=faqs&message=' . urlencode('Invalid FAQ ID.') . '&type=error');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: ../settings.php?tab=faqs&message=' . urlencode('FAQ deleted successfully.') . '&type=success');
    exit;
} catch (Exception $e) {
    header('Location: ../settings.php?tab=faqs&message=' . urlencode('Database error: ' . $e->getMessage()) . '&type=error');
    exit;
}

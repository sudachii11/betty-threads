<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = current_user();
if (!$user || !is_lead_admin($user)) {
    die('Unauthorized: Only the Lead Admin can manage FAQs.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $question = trim($_POST['question'] ?? '');
    $answer = trim($_POST['answer'] ?? '');
    $icon = trim($_POST['icon'] ?? 'help');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($question) || empty($answer)) {
        header('Location: ../settings.php?tab=faqs&message=' . urlencode('Question and answer are required.') . '&type=error');
        exit;
    }

    try {
        if (!empty($id)) {
            // Update
            $stmt = $pdo->prepare("UPDATE faqs SET question = ?, answer = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$question, $answer, $icon, $sort_order, $is_active, $id]);
            $msg = 'FAQ updated successfully.';
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$question, $answer, $icon, $sort_order, $is_active]);
            $msg = 'FAQ added successfully.';
        }
        header('Location: ../settings.php?tab=faqs&message=' . urlencode($msg) . '&type=success');
        exit;
    } catch (Exception $e) {
        header('Location: ../settings.php?tab=faqs&message=' . urlencode('Database error: ' . $e->getMessage()) . '&type=error');
        exit;
    }
}

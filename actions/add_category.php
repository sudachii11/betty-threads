<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

require_action_login();

$user = current_user();
if (!$user || !is_lead_admin($user)) {
    echo json_encode(['success' => false, 'message' => 'Access denied: Only the Lead Admin can manage categories.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$name = trim($_POST['name'] ?? '');

if ($name === '') {
    echo json_encode(['success' => false, 'message' => 'Category name cannot be empty.']);
    exit;
}

if (strlen($name) > 100) {
    echo json_encode(['success' => false, 'message' => 'Category name is too long (max 100 characters).']);
    exit;
}

// Normalise
$name = ucwords(strtolower(trim(preg_replace('/\s+/', ' ', $name))));

// Duplicate check (including archived)
$existing = fetch_one($pdo, 'SELECT id, is_archived FROM categories WHERE LOWER(name) = LOWER(?)', [$name]);
if ($existing) {
    if ($existing['is_archived']) {
        echo json_encode(['success' => false, 'message' => "\"$name\" already exists in Archived Categories. Restore it instead."]);
    } else {
        echo json_encode(['success' => false, 'message' => "A category named \"$name\" already exists."]);
    }
    exit;
}

try {
    $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
    $newId = (int)$pdo->lastInsertId();

    log_activity($pdo, 'Category Added', "New category \"$name\" was added in Settings.", 'category');

    echo json_encode(['success' => true, 'id' => $newId, 'name' => $name]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}

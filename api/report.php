<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config/db.php';

$entity_type = $_POST['entity_type'] ?? '';
$entity_id = intval($_POST['entity_id'] ?? 0);
$category = trim($_POST['category'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if (empty($entity_type) || empty($entity_id) || empty($category)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

if (!in_array($entity_type, ['post', 'comment'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid entity type.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO reports (reporter_id, entity_type, entity_id, category, reason) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $entity_type, $entity_id, $category, $reason]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

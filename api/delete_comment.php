<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['comment_id'])) {
    echo json_encode(['success' => false, 'error' => 'Missing comment ID']);
    exit;
}

$comment_id = (int)$data['comment_id'];
$user_id = $_SESSION['user_id'];

// Check ownership
$stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);
$owner_id = $stmt->fetchColumn();

if ($owner_id !== $user_id) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Delete comment
$stmt = $pdo->prepare("UPDATE comments SET deleted_at = NOW() WHERE id = ?");
if ($stmt->execute([$comment_id])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}

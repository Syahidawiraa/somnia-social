<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    echo json_encode(['success' => true, 'results' => []]);
    exit;
}

require_once '../config/db.php';

try {
    // Search users by username (prioritize starts_with by sorting later or just returning everything matching)
    $like_q = "%$q%";
    $stmt = $pdo->prepare("SELECT username, avatar, roles FROM users WHERE username LIKE ? AND username != 'admin' AND role != 'admin' LIMIT 10");
    $stmt->execute([$like_q]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'results' => $users]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error']);
}

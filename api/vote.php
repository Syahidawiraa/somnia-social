<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Please log in to vote.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$target_id = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
$tx_hash = isset($_POST['tx_hash']) ? trim($_POST['tx_hash']) : '';

if (!$target_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid target.']);
    exit;
}

if ($target_id === $user_id) {
    echo json_encode(['success' => false, 'error' => 'You cannot vote for yourself!']);
    exit;
}

if (empty($tx_hash)) {
    echo json_encode(['success' => false, 'error' => 'Transaction hash is required.']);
    exit;
}

try {
    // Increment votes
    $stmt = $pdo->prepare("UPDATE users SET votes = votes + 1 WHERE id = ?");
    $stmt->execute([$target_id]);

    // Also notify the target user
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $voter_name = $stmt->fetchColumn() ?: 'Someone';

    $msg = "You received a vote from @{$voter_name}! Tx: " . substr($tx_hash, 0, 10) . "...";
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, actor_id, type, entity_type, entity_id, message) VALUES (?, ?, 'vote', 'user', ?, ?)");
    $stmt->execute([$target_id, $user_id, $user_id, $msg]);

    echo json_encode(['success' => true, 'message' => 'Vote cast successfully!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

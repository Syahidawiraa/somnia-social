<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

try {
    $stmt = $pdo->prepare("UPDATE users SET has_seen_tour = 1 WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    echo json_encode(['status' => 'success']);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}

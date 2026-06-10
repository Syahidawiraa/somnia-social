<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo JSON_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['wallet_address'])) {
    $wallet = trim($data['wallet_address']);
    $stmt = $pdo->prepare("UPDATE users SET wallet_address = ? WHERE id = ?");
    if ($stmt->execute([$wallet, $_SESSION['user_id']])) {
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid data']);

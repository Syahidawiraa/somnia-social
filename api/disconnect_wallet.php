<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

try {
    // Clear the current user's wallet
    $stmt = $pdo->prepare("UPDATE users SET wallet_address = NULL WHERE id = ?");
    if ($stmt->execute([$_SESSION['user_id']])) {
        // Also update session
        unset($_SESSION['wallet_address']);
        echo json_encode(['success' => true, 'message' => 'Wallet disconnected successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update database']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

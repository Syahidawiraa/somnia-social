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

$input = json_decode(file_get_contents('php://input'), true);
$wallet_address = trim($input['wallet_address'] ?? '');

if (empty($wallet_address)) {
    echo json_encode(['success' => false, 'error' => 'Wallet address is required']);
    exit;
}

// Convert to lowercase for consistency
$wallet_address = strtolower($wallet_address);

try {
    // Check if this wallet is already connected to another user
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE wallet_address = ? AND id != ?");
    $stmt->execute([$wallet_address, $_SESSION['user_id']]);
    if ($existing = $stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'This wallet is already connected to another account (@' . $existing['username'] . '). 1 user = 1 wallet.']);
        exit;
    }

    // Update the current user's wallet
    $stmt = $pdo->prepare("UPDATE users SET wallet_address = ? WHERE id = ?");
    if ($stmt->execute([$wallet_address, $_SESSION['user_id']])) {
        // Also update session to make it easier to access
        $_SESSION['wallet_address'] = $wallet_address;
        echo json_encode(['success' => true, 'message' => 'Wallet connected successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update database']);
    }
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        echo json_encode(['success' => false, 'error' => 'This wallet is already connected to another account.']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
}

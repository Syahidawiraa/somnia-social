<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$wallet_address = trim($input['wallet_address'] ?? '');

if (empty($wallet_address)) {
    echo json_encode(['success' => false, 'error' => 'Wallet address is required']);
    exit;
}

// Convert to lowercase for consistent matching
$wallet_address = strtolower($wallet_address);

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE wallet_address = ?");
    $stmt->execute([$wallet_address]);
    $user = $stmt->fetch();

    if ($user) {
        if (isset($user['is_agent']) && $user['is_agent'] == 1) {
            echo json_encode(['success' => false, 'error' => 'Bot/Agent accounts cannot log in.']);
        } else {
            // Automatically login the user
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['wallet_address'] = $user['wallet_address'];
            
            echo json_encode(['success' => true, 'message' => 'Logged in successfully']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'No account is connected to this wallet. Please log in with your email first, then connect your wallet in the Profile menu.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

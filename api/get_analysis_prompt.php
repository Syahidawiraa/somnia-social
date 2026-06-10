<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/SomniaAgent.php';

header('Content-Type: application/json');

$coinName = $_GET['coin'] ?? '';

if (empty($coinName)) {
    echo json_encode(['success' => false, 'error' => 'Coin name is required.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in.']);
    exit;
}

$prompts = SomniaAgent::getAnalyzeCoinPrompt($coinName);

echo json_encode([
    'success' => true,
    'system' => $prompts['system'],
    'user' => $prompts['user']
]);

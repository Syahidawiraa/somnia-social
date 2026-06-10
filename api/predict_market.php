<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/SomniaAgent.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$question = $input['question'] ?? '';

if (empty($question)) {
    echo json_encode(['success' => false, 'error' => 'No question provided']);
    exit;
}

try {
    if (isset($input['get_prompt']) && $input['get_prompt']) {
        $prompt = "Question: " . $question;
        $system = "You are a Prediction Agent tasked with answering prediction questions. Output format (EXACTLY LIKE THIS):\nQuestion: [Question text]\nChoice: YES or NO\nReason: [Brief explanation based on data]\nConfidence: [Percentage 0-100%]\nBet amount: [Amount between 10-100 SOMI]";
        echo json_encode(['success' => true, 'system' => $system, 'user' => $prompt]);
        exit;
    }

    $result = SomniaAgent::predictMarket($question);
    echo json_encode(['success' => true, 'prediction' => $result]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

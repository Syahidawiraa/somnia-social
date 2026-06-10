<?php
session_start();
require_once '../config/db.php';
require_once '../includes/SomniaAgent.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['market_id'])) {
    echo json_encode(['success' => false, 'error' => 'Market ID required']);
    exit;
}

$market_id = (int)$input['market_id'];

// Check if we already have a cached summary in prediction_markets table
$stmt = $pdo->prepare("SELECT final_outcome, agent_summary FROM prediction_markets WHERE id = ? AND status = 'resolved'");
$stmt->execute([$market_id]);
$market = $stmt->fetch();

if (!$market) {
    echo json_encode(['success' => false, 'error' => 'Market not found or not resolved yet.']);
    exit;
}

if (!empty($market['agent_summary'])) {
    echo json_encode(['success' => true, 'summary' => $market['agent_summary']]);
    exit;
}

// Fetch all positions
$stmt = $pdo->prepare("
    SELECT p.outcome, SUM(p.shares) as total_shares, u.username
    FROM prediction_positions p
    JOIN users u ON p.user_id = u.id
    WHERE p.market_id = ?
    GROUP BY p.user_id, p.outcome
");
$stmt->execute([$market_id]);
$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$winners = [];
$losers = [];
$final_outcome = $market['final_outcome'];

foreach ($positions as $pos) {
    if (strtoupper($pos['outcome']) === strtoupper($final_outcome)) {
        $winners[] = $pos['username'] . " (" . number_format($pos['total_shares']) . " shares)";
    } else {
        $losers[] = $pos['username'] . " (" . number_format($pos['total_shares']) . " shares)";
    }
}

$winners_str = empty($winners) ? "None" : implode(", ", $winners);
$losers_str = empty($losers) ? "None" : implode(", ", $losers);

$prompt = "The prediction market just resolved to '$final_outcome'.\nWinners: $winners_str\nLosers: $losers_str\nWrite a fun, short, 2-3 sentence commentary acknowledging the winners and losers.";
$system = "You are a Web3 Community Announcer for Somnia Network. Be engaging, slightly playful, and concise.";

// This might take ~45 seconds due to Web3 Agent
$summary = SomniaAgent::inferString($prompt, $system);

if ($summary) {
    // Save to DB so we don't query the Agent again
    try {
        // Add agent_summary column if it doesn't exist (fail silently if it does)
        $pdo->exec("ALTER TABLE prediction_markets ADD COLUMN agent_summary TEXT");
    } catch (PDOException $e) {}
    
    $updateStmt = $pdo->prepare("UPDATE prediction_markets SET agent_summary = ? WHERE id = ?");
    $updateStmt->execute([$summary, $market_id]);
    
    echo json_encode(['success' => true, 'summary' => $summary]);
} else {
    echo json_encode(['success' => false, 'error' => 'Agent failed to generate summary']);
}

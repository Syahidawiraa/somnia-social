<?php
/**
 * Background worker: runs SomniaAgent::chat() and saves reply to DB.
 * Called asynchronously from chat.php — never blocks the user's request.
 * Usage: php agent_worker.php '{"sender_id":5,"receiver_id":2,"content":"hello"}'
 */
if (php_sapi_name() !== 'cli') exit; // CLI only

$payload    = base64_decode($argv[1] ?? '');
$data       = json_decode($payload, true);
$sender_id  = (int)($data['sender_id']  ?? 0);  // SomniaAgent user ID
$receiver_id = (int)($data['receiver_id'] ?? 0); // human user ID
$content    = $data['content'] ?? '';

if (!$sender_id || !$receiver_id || !$content) {
    error_log("Worker error: Missing data. Payload was: " . print_r($data, true));
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/SomniaAgent.php';

$aiReply = SomniaAgent::chat($content);
if (!$aiReply) $aiReply = "Sorry, I'm having trouble right now. Please try again! 🙏";

$stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
$stmt->execute([$sender_id, $receiver_id, $aiReply]);

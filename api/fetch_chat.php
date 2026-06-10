<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_GET['user']) || !isset($_GET['last_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$user_id = $_SESSION['user_id'];
$other_user_id = (int)$_GET['user'];
$last_id = (int)$_GET['last_id'];

// Fetch any new messages sent by other_user_id to user_id that have id > last_id
$stmt = $pdo->prepare("
    SELECT m.*, u.username as sender_name, u.avatar as sender_avatar 
    FROM messages m 
    JOIN users u ON m.sender_id = u.id 
    WHERE m.sender_id = ? AND m.receiver_id = ? AND m.id > ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$other_user_id, $user_id, $last_id]);
$new_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($new_messages) > 0) {
    // Mark these as read since they are being fetched to the active chat screen
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND id > ?")->execute([$other_user_id, $user_id, $last_id]);
    
    $formatted = [];
    foreach ($new_messages as $msg) {
        $is_system_tip = (strpos($msg['content'], '[SYSTEM_TIP]:') === 0);
        $formatted[] = [
            'id' => $msg['id'],
            'content' => $msg['content'],
            'time' => date('H:i', strtotime($msg['created_at'])),
            'is_system_tip' => $is_system_tip
        ];
    }
    echo json_encode(['success' => true, 'messages' => $formatted]);
} else {
    echo json_encode(['success' => true, 'messages' => []]);
}

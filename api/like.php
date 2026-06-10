<?php
session_start();
require_once '../config/db.php';
require_once '../includes/Notifications.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$entity_type = $_POST['entity_type'] ?? '';
$entity_id = (int)($_POST['entity_id'] ?? 0);

if (!$entity_type || !$entity_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND entity_type = ? AND entity_id = ?");
    $stmt->execute([$user_id, $entity_type, $entity_id]);
    
    if ($stmt->fetch()) {
        // Unlike
        $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND entity_type = ? AND entity_id = ?")->execute([$user_id, $entity_type, $entity_id]);
        
        // Decrement count
        if ($entity_type === 'community') {
            $pdo->prepare("UPDATE community_feed SET likes = GREATEST(likes - 1, 0) WHERE id = ?")->execute([$entity_id]);
        }
        
        echo json_encode(['success' => true, 'action' => 'unliked']);
    } else {
        // Like
        $pdo->prepare("INSERT INTO likes (user_id, entity_type, entity_id) VALUES (?, ?, ?)")->execute([$user_id, $entity_type, $entity_id]);
        
        // Increment count
        if ($entity_type === 'community') {
            $pdo->prepare("UPDATE community_feed SET likes = likes + 1 WHERE id = ?")->execute([$entity_id]);
            
            // Notify author
            $stmt = $pdo->prepare("SELECT author_name FROM community_feed WHERE id = ?");
            $stmt->execute([$entity_id]);
            if ($author_name = $stmt->fetchColumn()) {
                $stmt2 = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt2->execute([$author_name]);
                if ($author_id = $stmt2->fetchColumn()) {
                    Notifications::create($pdo, $author_id, $user_id, 'like', 'community', $entity_id, "liked your post.");
                }
            }
        }
        
        echo json_encode(['success' => true, 'action' => 'liked']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$post_id = $input['post_id'] ?? null;

if (!$post_id) {
    echo json_encode(['success' => false, 'error' => 'Post ID required']);
    exit;
}

require_once '../config/db.php';
$user_id = $_SESSION['user_id'];

try {
    // 1. Verify ownership and get the image path
    $stmt = $pdo->prepare("SELECT user_id, image FROM community_feed WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();

    if (!$post) {
        echo json_encode(['success' => false, 'error' => 'Post not found']);
        exit;
    }

    if ($post['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized to delete this post']);
        exit;
    }

    // 2. Delete media file if it exists
    if (!empty($post['image'])) {
        // Handle images that might be just filenames or urls. 
        // We only delete local files.
        if (strpos($post['image'], 'http') !== 0) {
            $file_path = __DIR__ . '/uploads/' . $post['image'];
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }
    }

    // 3. Delete from DB (Transactions are recommended but we'll do sequential)
    $pdo->beginTransaction();

    // Soft delete comments
    $stmt = $pdo->prepare("UPDATE comments SET deleted_at = NOW() WHERE entity_type = 'community' AND entity_id = ?");
    $stmt->execute([$post_id]);

    // Soft delete likes
    $stmt = $pdo->prepare("UPDATE likes SET deleted_at = NOW() WHERE entity_type = 'community' AND entity_id = ?");
    $stmt->execute([$post_id]);

    // Soft delete notifications related to this post (e.g. someone liked/commented)
    // Note: this assumes entity_id matches the post.
    $stmt = $pdo->prepare("UPDATE notifications SET deleted_at = NOW() WHERE entity_type = 'community' AND entity_id = ?");
    $stmt->execute([$post_id]);

    // Soft delete the post itself
    $stmt = $pdo->prepare("UPDATE community_feed SET deleted_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$post_id, $user_id]);

    $pdo->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}

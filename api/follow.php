<?php
session_start();
require_once '../config/db.php';
require_once '../includes/Notifications.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['target_username'])) {
    echo json_encode(['success' => false, 'error' => 'Missing target username']);
    exit;
}

$target_username = trim($input['target_username']);
$follower_id = $_SESSION['user_id'];

// Get target user ID
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$target_username]);
$following_id = $stmt->fetchColumn();

if (!$following_id) {
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

if ($follower_id == $following_id) {
    echo json_encode(['success' => false, 'error' => 'You cannot follow yourself']);
    exit;
}

// Check if already following
$stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->execute([$follower_id, $following_id]);
$is_following = (bool)$stmt->fetch();

if ($is_following) {
    // Unfollow
    $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$follower_id, $following_id]);
    $new_status = 'unfollowed';
} else {
    // Follow
    $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
    $stmt->execute([$follower_id, $following_id]);
    $new_status = 'followed';
    
    // Notify the target user
    Notifications::create($pdo, $following_id, $follower_id, 'follow', 'user', $follower_id, "started following you");
}

// Get updated follower count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$stmt->execute([$following_id]);
$follower_count = $stmt->fetchColumn();

echo json_encode([
    'success' => true,
    'status' => $new_status,
    'follower_count' => $follower_count
]);

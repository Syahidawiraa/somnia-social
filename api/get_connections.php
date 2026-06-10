<?php
session_start();
header('Content-Type: application/json');

require_once '../config/db.php';

$user_id = $_GET['user_id'] ?? null;
$type = $_GET['type'] ?? 'followers'; // 'followers' or 'following'

if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'Missing user ID']);
    exit;
}

try {
    if ($type === 'followers') {
        // Get users who follow this user
        $stmt = $pdo->prepare("
            SELECT u.username, u.avatar, u.bio, u.roles 
            FROM follows f
            JOIN users u ON f.follower_id = u.id
            WHERE f.following_id = ?
            ORDER BY f.created_at DESC
        ");
    } else {
        // Get users who this user is following
        $stmt = $pdo->prepare("
            SELECT u.username, u.avatar, u.bio, u.roles 
            FROM follows f
            JOIN users u ON f.following_id = u.id
            WHERE f.follower_id = ?
            ORDER BY f.created_at DESC
        ");
    }
    
    $stmt->execute([$user_id]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'users' => $users]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error']);
}

<?php
session_start();
require_once '../config/db.php';

$q = trim($_GET['q'] ?? '');
if (empty($q)) {
    echo json_encode(['users' => [], 'posts' => []]);
    exit;
}

$like_q = "%$q%";

// Search users
$stmt_users = $pdo->prepare("SELECT id, username, avatar FROM users WHERE username LIKE ? AND username != 'admin' AND role != 'admin' LIMIT 5");
$stmt_users->execute([$like_q]);
$users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// Search posts
$stmt_posts = $pdo->prepare("
    SELECT c.id, c.content, u.username as author_handle
    FROM community_feed c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.content LIKE ? 
    ORDER BY c.created_at DESC 
    LIMIT 5
");
$stmt_posts->execute([$like_q]);
$posts = $stmt_posts->fetchAll(PDO::FETCH_ASSOC);

foreach ($posts as &$post) {
    $text = htmlspecialchars($post['content']);
    if (mb_strlen($text) > 60) {
        $text = mb_substr($text, 0, 60) . '...';
    }
    $post['content_snippet'] = $text;
}

// Search news
$stmt_news = $pdo->prepare("SELECT id, title, slug, image FROM news WHERE title LIKE ? LIMIT 5");
$stmt_news->execute([$like_q]);
$news = $stmt_news->fetchAll(PDO::FETCH_ASSOC);

// Search ecosystem
$stmt_eco = $pdo->prepare("SELECT id, title, category, image FROM ecosystem_projects WHERE title LIKE ? LIMIT 5");
$stmt_eco->execute([$like_q]);
$ecosystem = $stmt_eco->fetchAll(PDO::FETCH_ASSOC);

// Search events
$stmt_events = $pdo->prepare("SELECT id, title, type, image FROM events WHERE title LIKE ? LIMIT 5");
$stmt_events->execute([$like_q]);
$events = $stmt_events->fetchAll(PDO::FETCH_ASSOC);

// Search replies
$stmt_replies = $pdo->prepare("
    SELECT c.id, c.content, c.entity_id, u.username as author_handle 
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.content LIKE ? AND c.entity_type = 'community' 
    ORDER BY c.created_at DESC 
    LIMIT 5
");
$stmt_replies->execute([$like_q]);
$replies = $stmt_replies->fetchAll(PDO::FETCH_ASSOC);

foreach ($replies as &$reply) {
    $text = htmlspecialchars($reply['content']);
    if (mb_strlen($text) > 60) {
        $text = mb_substr($text, 0, 60) . '...';
    }
    $reply['content_snippet'] = $text;
}

echo json_encode([
    'users' => $users,
    'posts' => $posts,
    'news' => $news,
    'ecosystem' => $ecosystem,
    'events' => $events,
    'replies' => $replies
]);

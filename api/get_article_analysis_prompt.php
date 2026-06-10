<?php
session_start();
require_once '../config/db.php';
require_once '../includes/SomniaAgent.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in to use the Somnia Agent.']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'No article ID provided.']);
    exit;
}

$articleId = (int)$_GET['id'];

$stmt = $pdo->prepare("SELECT content FROM news WHERE id = :id");
$stmt->execute([':id' => $articleId]);
$news = $stmt->fetch();

if (!$news) {
    echo json_encode(['success' => false, 'error' => 'Article not found.']);
    exit;
}

$promptData = SomniaAgent::getAnalyzeArticlePrompt($news['content']);

echo json_encode([
    'success' => true,
    'system' => $promptData['system'],
    'user' => $promptData['user']
]);

<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Get image first to delete it
    $stmt = $pdo->prepare("SELECT image FROM news WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $news = $stmt->fetch();
    
    if ($news) {
        if ($news['image'] && file_exists('../uploads/' . $news['image'])) {
            unlink('../uploads/' . $news['image']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM news WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }
}

header("Location: index.php");
exit;

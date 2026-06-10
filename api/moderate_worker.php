<?php
/**
 * Background worker: runs SomniaAgent::moderateComment() asynchronously.
 * If the comment is flagged as unsafe, it deletes it from the database.
 * Usage: php moderate_worker.php <comment_id>
 */
if (php_sapi_name() !== 'cli') exit; // CLI only

$commentId = (int)($argv[1] ?? 0);
if (!$commentId) exit;

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/SomniaAgent.php';

$stmt = $pdo->prepare("SELECT content FROM comments WHERE id = ?");
$stmt->execute([$commentId]);
$content = $stmt->fetchColumn();

if ($content) {
    $result = SomniaAgent::moderateComment($content);
    if ($result === 'unsafe') {
        // AI flagged it as inappropriate — remove it
        $stmtDel = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmtDel->execute([$commentId]);
        error_log("Comment ID $commentId deleted due to unsafe content.");
    }
}

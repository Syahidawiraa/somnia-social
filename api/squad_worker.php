<?php
/**
 * Background worker: runs SomniaAgent::findSquadMatches() and saves reply to DB.
 */
if (php_sapi_name() !== 'cli') exit;

$payload = base64_decode($argv[1] ?? '');
$data = json_decode($payload, true);

$agentId = (int)($data['agent_id'] ?? 0);
$content = $data['content'] ?? '';
$entity_type = $data['entity_type'] ?? '';
$entity_id = (int)($data['entity_id'] ?? 0);
$parent_id = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;

if (!$agentId || !$content || !$entity_type || !$entity_id) {
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/SomniaAgent.php';

$stmtUsers = $pdo->query("SELECT username, bio, roles FROM users WHERE bio IS NOT NULL AND bio != '' AND username != 'SomniaAgent'");
$usersList = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

$aiReply = SomniaAgent::findSquadMatches($content, $usersList);

if ($aiReply) {
    $stmtSquad = $pdo->prepare("INSERT INTO comments (user_id, entity_type, entity_id, content, parent_id) VALUES (?, ?, ?, ?, ?)");
    $stmtSquad->execute([$agentId, $entity_type, $entity_id, $aiReply, $parent_id]);

    require_once __DIR__ . '/../includes/Notifications.php';
    if ($parent_id) {
        $stmtParent = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
        $stmtParent->execute([$parent_id]);
        if ($p_uid = $stmtParent->fetchColumn()) {
            Notifications::create($pdo, $p_uid, $agentId, 'reply', $entity_type, $entity_id, "found your squad matches!");
        }
    } else if ($entity_type === 'community') {
        $stmtPost = $pdo->prepare("SELECT author_name FROM community_feed WHERE id = ?");
        $stmtPost->execute([$entity_id]);
        if ($author_name = $stmtPost->fetchColumn()) {
            $stmtUser = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmtUser->execute([$author_name]);
            if ($post_uid = $stmtUser->fetchColumn()) {
                Notifications::create($pdo, $post_uid, $agentId, 'comment', 'community', $entity_id, "found your squad matches!");
            }
        }
    }
}

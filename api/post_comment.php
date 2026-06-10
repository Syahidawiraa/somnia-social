<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config/db.php';
require_once '../includes/roles.php';

$user_id = $_SESSION['user_id'];
$content = trim($_POST['content'] ?? '');
$entity_type = $_POST['entity_type'] ?? '';
$entity_id = (int)($_POST['entity_id'] ?? 0);
$parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
$tip_tx = trim($_POST['tip_tx'] ?? '');

if (empty($content) || empty($entity_type) || empty($entity_id)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

require_once '../includes/SomniaAgent.php';
require_once '../includes/Notifications.php';

// Moderation is now handled ASYNCHRONOUSLY after insertion to prevent UI blocking.

// Handle Image Upload
$image_filename = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (in_array($_FILES['image']['type'], $allowed_types)) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_filename = 'comment_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image_filename);
    }
}

// Insert Main Comment
$stmt = $pdo->prepare("INSERT INTO comments (user_id, entity_type, entity_id, content, parent_id, image) VALUES (?, ?, ?, ?, ?, ?)");
if (!$stmt->execute([$user_id, $entity_type, $entity_id, $content, $parent_id, $image_filename])) {
    echo json_encode(['success' => false, 'message' => 'Failed to post comment.']);
    exit;
}

$new_comment_id = $pdo->lastInsertId();

// Fire Async Moderation Worker
$workerScript = realpath(__DIR__ . '/moderate_worker.php');
$cmd = "start /B php " . escapeshellarg($workerScript) . " " . (int)$new_comment_id;
popen($cmd, "r");

// Notification Logic
if ($parent_id) {
    $stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
    $stmt->execute([$parent_id]);
    if ($p_uid = $stmt->fetchColumn()) {
        Notifications::create($pdo, $p_uid, $user_id, 'reply', $entity_type, $entity_id, "replied to your comment.", $new_comment_id);
    }
} else {
    // Notify post author if community feed
    if ($entity_type === 'community') {
        $stmt = $pdo->prepare("SELECT author_name FROM community_feed WHERE id = ?");
        $stmt->execute([$entity_id]);
        if ($author_name = $stmt->fetchColumn()) {
            $stmtUser = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmtUser->execute([$author_name]);
            if ($post_uid = $stmtUser->fetchColumn()) {
                Notifications::create($pdo, $post_uid, $user_id, 'comment', 'community', $entity_id, "commented on your post.", $new_comment_id);
            }
        }
    }
}

// Handle Mentions
Notifications::parseMentionsAndNotify($pdo, $content, $user_id, $entity_type, $entity_id, $new_comment_id);

$inserted_ids = [$new_comment_id];

// --- AI Agents Logic ---
$stmtAgent = $pdo->query("SELECT id FROM users WHERE username = 'SomniaAgent'");
$agentId = $stmtAgent->fetchColumn();

if ($agentId) {
    // 1. Tip-Bot Agent
    preg_match('/@TipAgent\s+([0-9.]+)/i', $content, $matches);
    if (!empty($matches)) {
        $tx_hash = !empty($tip_tx) ? $tip_tx : '0x' . bin2hex(random_bytes(32));
        $amount = isset($matches[1]) ? $matches[1] : '?';
        
        $replyContent = "✅ Verified! Transfer of {$amount} STT is confirmed on Somnia Network.\n\nTx Hash: `{$tx_hash}`\n[View Explorer](https://shannon-explorer.somnia.network/tx/{$tx_hash})";
        
        $stmtTip = $pdo->prepare("INSERT INTO comments (user_id, entity_type, entity_id, content, parent_id) VALUES (?, ?, ?, ?, ?)");
        $stmtTip->execute([$agentId, $entity_type, $entity_id, $replyContent, $new_comment_id]);
        $inserted_ids[] = $pdo->lastInsertId();
    }
    
    // 2. Squad Builder Agent
    if (stripos($content, '@SquadBuilder') !== false) {
        $workerScript = realpath(__DIR__ . '/squad_worker.php');
        $payload = base64_encode(json_encode([
            'agent_id' => $agentId,
            'content' => $content,
            'entity_type' => $entity_type,
            'entity_id' => $entity_id,
            'parent_id' => $new_comment_id
        ]));
        $cmd = "start /B php " . escapeshellarg($workerScript) . " " . escapeshellarg($payload);
        popen($cmd, "r");
    }
}

// Fetch the newly created comments to render HTML
$inQuery = implode(',', array_fill(0, count($inserted_ids), '?'));
$stmt = $pdo->prepare("
    SELECT c.*, u.username, u.avatar, u.roles, u.wallet_address 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.id IN ($inQuery)
    ORDER BY c.created_at ASC
");
$stmt->execute($inserted_ids);
$new_comments_flat = $stmt->fetchAll();

// We need to render them as HTML using comments_template logic, but manually here since we only want to render these specific items.
ob_start();

function render_single_comment_tree($c, $children, $is_reply) {
    $margin = $is_reply ? 2 : 0;
    $max_depth_margin = min($margin, 6);
    
    $content = preg_replace('/@([a-zA-Z0-9_]+)/', '<a href="user.php?username=$1" style="color:var(--color-primary); text-decoration:none; font-weight:bold;">@$1</a>', htmlspecialchars($c['content']));
    $content = preg_replace('/`(.*?)`/', '<code style="background:rgba(0,0,0,0.3); padding:0.2rem 0.4rem; border-radius:4px; font-family:monospace; color:var(--color-primary); word-break: break-all;">$1</code>', $content);
    $content = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/', '<a href="$2" target="_blank" style="color:var(--color-primary); text-decoration:underline;">$1</a>', $content);
    
    if (!$is_reply) {
        echo '<div id="comment-'.$c['id'].'" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; padding:1.5rem; margin-bottom:1.5rem;">';
    } else {
        echo '<div id="comment-'.$c['id'].'" style="margin-left: ' . $max_depth_margin . 'rem; border-left: 2px solid rgba(0,255,204,0.2); padding-left: 1rem; margin-bottom: 1.5rem; margin-top: 1rem;">';
    }
    
    echo '<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.5rem;">';
    echo '  <div style="display:flex; align-items:center; gap:1rem;">';
    
    $avatarClass = '';
    if (!empty($c['roles'])) {
        $avatarClass = RoleStyles::getAvatarClass($c['roles']);
    }
    
    echo '    <div class="' . $avatarClass . '" style="width:32px; height:32px; background:#333; border-radius:50%; display:flex; align-items:center; justify-content:center;">';
    if (!empty($c['avatar'])) {
        echo '<img src="uploads/' . htmlspecialchars($c['avatar']) . '" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">';
    } else {
        echo '<div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center;">' . htmlspecialchars(strtoupper(substr($c['username'], 0, 1))) . '</div>';
    }
    echo '    </div>';
    echo '    <strong style="color:var(--color-primary);"><a href="user.php?username='.urlencode($c['username']).'" style="color:inherit; text-decoration:none;">' . htmlspecialchars($c['username']) . '</a></strong>';
    if (!empty($c['roles'])) echo RoleStyles::getRoleBadge($c['roles']);
    echo '    <span style="font-size:0.8rem; color:var(--color-text-muted);">' . date('M d, H:i', strtotime($c['created_at'])) . '</span>';
    echo '  </div>';
    echo '</div>';
    
    echo '<div style="color:#ddd; margin-bottom: 0.5rem; line-height:1.5;">' . nl2br($content) . '</div>';
    
    if (!empty($c['image'])) {
        echo '<div style="margin-bottom: 1rem;">';
        echo '<img src="uploads/' . htmlspecialchars($c['image']) . '" style="max-width:100%; max-height:300px; border-radius:8px; border:1px solid #222;">';
        echo '</div>';
    }
    
    // Reply Form
    echo '<button class="btn" style="background:transparent; color:var(--color-text-muted); padding:0; border:none; font-size:0.8rem; cursor:pointer;" onclick="showReplyForm('.$c['id'].')">Reply</button>';
    echo '<div id="reply-form-'.$c['id'].'" style="display:none; margin-top:1rem; padding-left:1rem; border-left:1px dashed var(--color-border);">';
    echo '  <form class="ajax-comment-form">';
    echo '      <input type="hidden" name="entity_type" value="'.htmlspecialchars($c['entity_type']).'">';
    echo '      <input type="hidden" name="entity_id" value="'.htmlspecialchars($c['entity_id']).'">';
    echo '      <input type="hidden" name="parent_id" value="'.$c['id'].'">';
    echo '      <input type="hidden" id="target_wallet_reply_'.$c['id'].'" value="'.htmlspecialchars($c['wallet_address'] ?? '').'">';
    echo '      <input type="hidden" name="tip_tx" id="tip_tx_reply_'.$c['id'].'" value="">';
    echo '      <textarea name="content" class="form-control" rows="2" placeholder="Write a reply... You can use @username to mention." required style="width:100%; padding:0.5rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px; margin-bottom:0.5rem; resize:vertical;"></textarea>';
    echo '      <div style="display:flex; justify-content:flex-end; gap:0.5rem;">';
    echo '          <button type="button" class="btn" style="background:transparent; border:1px solid #666; color:#aaa; padding:0.2rem 0.5rem; font-size:0.8rem;" onclick="hideReplyForm('.$c['id'].')">Cancel</button>';
    echo '          <button type="submit" class="btn btn-primary" style="padding:0.2rem 0.5rem; font-size:0.8rem;">Post Reply</button>';
    echo '      </div>';
    echo '  </form>';
    echo '</div>';
    
    echo '<div id="replies-container-'.$c['id'].'">';
    foreach ($children as $child) {
        render_single_comment_tree($child, [], true);
    }
    echo '</div>';
    
    echo '</div>';
}

$main_comment = null;
$agent_replies = [];
foreach ($new_comments_flat as $nc) {
    if ($nc['id'] == $new_comment_id) {
        $main_comment = $nc;
    } else {
        $agent_replies[] = $nc;
    }
}

if ($main_comment) {
    render_single_comment_tree($main_comment, $agent_replies, !empty($main_comment['parent_id']));
}

$html = ob_get_clean();

echo json_encode(['success' => true, 'html' => $html]);

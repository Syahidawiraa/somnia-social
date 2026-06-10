<?php
// Recursive function to render comments
function render_comments($comments, $parent_id = null, $depth = 0) {
    if (!isset($comments[$parent_id])) return;
    
    foreach ($comments[$parent_id] as $c) {
        $margin = $depth * 2; // rem
        $max_depth_margin = min($margin, 6); // max indentation
        
        $content = preg_replace('/@([a-zA-Z0-9_]+)/', '<a href="user.php?username=$1" style="color:var(--color-primary); text-decoration:none; font-weight:bold;">@$1</a>', htmlspecialchars($c['content']));
        $content = preg_replace('/`(.*?)`/', '<code style="background:rgba(0,0,0,0.3); padding:0.2rem 0.4rem; border-radius:4px; font-family:monospace; color:var(--color-primary); word-break: break-all;">$1</code>', $content);
        $content = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/', '<a href="$2" target="_blank" style="color:var(--color-primary); text-decoration:underline;">$1</a>', $content);
        
        $is_top = ($depth == 0);
        
        if ($is_top) {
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
        
        if (isset($_SESSION['user_id'])) {
            echo '<div style="display:flex; gap:1rem; align-items:center;">';
            echo '<button class="btn" style="background:transparent; color:var(--color-text-muted); padding:0; border:none; font-size:0.8rem; cursor:pointer;" onclick="showReplyForm('.$c['id'].')">Reply</button>';
            echo '<button class="btn" style="background:transparent; color:var(--color-text-muted); padding:0; border:none; font-size:0.8rem; cursor:pointer;" onclick="openReportModal(\'comment\', '.$c['id'].')">🚩 Report</button>';
            echo '</div>';
            
            // Reply Form (hidden by default)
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
        }
        
        echo '<div id="replies-container-'.$c['id'].'">';
        render_comments($comments, $c['id'], $depth + 1);
        echo '</div>';
        
        echo '</div>'; // end comment block
    }
}
?>

<script>
function showReplyForm(id) {
    document.getElementById('reply-form-' + id).style.display = 'block';
}
function hideReplyForm(id) {
    document.getElementById('reply-form-' + id).style.display = 'none';
}
</script>

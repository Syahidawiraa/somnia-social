<?php
session_start();
require_once 'config/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: community.php");
    exit;
}

// Fetch Post
$stmt = $pdo->prepare("SELECT cf.*, u.wallet_address as author_wallet, u.roles FROM community_feed cf LEFT JOIN users u ON cf.author_name = u.username WHERE cf.id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    header("Location: community.php");
    exit;
}

// Fetch comments
$stmt = $pdo->prepare("SELECT c.*, u.username, u.avatar, u.wallet_address, u.roles FROM comments c JOIN users u ON c.user_id = u.id WHERE c.entity_type = 'community' AND c.entity_id = ? ORDER BY c.created_at ASC");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container page-transition" style="padding-top: 6rem; padding-bottom: 4rem; position:relative; z-index:1; max-width:800px;">
    
    <a href="community.php" style="margin-bottom: 2rem; display:inline-block; text-decoration:none; color:var(--color-primary);">&lt;&lt; Back to Feed</a>

    <!-- THE POST -->
    <div style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); margin-bottom: 2rem; overflow:hidden;">
        <div style="padding:1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1rem;">
                <a href="user.php?username=<?= urlencode($post['author_handle']) ?>" style="display:flex; gap:1rem; align-items:center; text-decoration:none;">
                    <?php 
                        $avatarClass = '';
                        if (!empty($post['roles'])) {
                            $avatarClass = RoleStyles::getAvatarClass($post['roles']);
                        }
                    ?>
                    <div class="<?= $avatarClass ?>" style="width: 48px; height: 48px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center;">
                        <?php if (!empty($post['author_avatar'])): ?>
                            <img src="<?= htmlspecialchars((strpos($post['author_avatar'], 'http') === 0) ? $post['author_avatar'] : 'uploads/'.$post['author_avatar']) ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center;">
                                <?= htmlspecialchars(strtoupper(substr($post['author_name'], 0, 1))) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 style="margin:0; font-size:1.1rem; color:var(--color-text);">
                            <?= htmlspecialchars($post['author_name']) ?>
                            <?php if (!empty($post['roles'])) echo RoleStyles::getRoleBadge($post['roles']); ?>
                        </h3>
                        <div style="font-size:0.85rem; color:var(--color-text-muted);">
                            @<?= htmlspecialchars($post['author_handle']) ?>
                        </div>
                    </div>
                </a>
                <div style="display:flex; gap:0.5rem; align-items:center;">
                    <span style="font-size:0.8rem; padding:0.2rem 0.6rem; border-radius:20px; background:rgba(0,255,204,0.1); color:var(--color-primary); border:1px solid rgba(0,255,204,0.3);">
                        <?= htmlspecialchars($post['type']) ?>
                    </span>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $post['user_id']): ?>
                        <button onclick="deletePost(<?= $post['id'] ?>)" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; display:flex; align-items:center; padding:0 0.2rem;" title="Delete Post">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" onmouseover="this.style.stroke='#ff3333'" onmouseout="this.style.stroke='currentColor'"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <div id="post-text-<?= $post['id'] ?>" data-original="<?= htmlspecialchars($post['content']) ?>" style="font-size:1.1rem; line-height:1.6; margin-bottom:1rem; color:var(--color-text);">
                <?php
                    $contentHtml = preg_replace('/@([a-zA-Z0-9_]+)/', '<a href="user.php?username=$1" style="color:var(--color-primary); text-decoration:none; font-weight:bold;">@$1</a>', htmlspecialchars($post['content']));
                    echo nl2br($contentHtml);
                ?>
            </div>
            
            <?php if (!empty($post['image'])): ?>
                <div style="margin-top:1rem; border-radius:8px; overflow:hidden; border:1px solid var(--color-border);">
                    <?php if (preg_match('/\.(mp4|webm|ogg)$/i', $post['image'])): ?>
                        <video src="<?= htmlspecialchars((strpos($post['image'], 'http') === 0) ? $post['image'] : 'uploads/'.$post['image']) ?>" controls style="width:100%; display:block; max-height:400px; background:#000;"></video>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars((strpos($post['image'], 'http') === 0) ? $post['image'] : 'uploads/'.$post['image']) ?>" class="somnia-lightbox" style="width:100%; display:block; max-height:400px; object-fit:contain; background:#000; cursor:zoom-in;">
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer Actions -->
        <?php
            $is_link = !empty($post['post_url']); 
            // Check if user liked this post
            $user_liked = false;
            if (isset($_SESSION['user_id'])) {
                $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND entity_type = 'community' AND entity_id = ?");
                $stmt->execute([$_SESSION['user_id'], $post['id']]);
                $user_liked = (bool)$stmt->fetch();
            }
            // Get comment count
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE entity_type = 'community' AND entity_id = ?");
            $stmt->execute([$post['id']]);
            $comment_count = $stmt->fetchColumn();
        ?>
        <div class="eco-card-metrics" style="padding: 1.5rem; background:rgba(0,0,0,0.2); border-top:1px solid var(--color-border); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div style="display:flex; gap:1.2rem; flex-wrap:wrap;">
                <!-- Like -->
                <button onclick="toggleLike(<?= $post['id'] ?>, this)" style="background:transparent; padding:0; border:none; color:<?= $user_liked ? 'var(--color-primary)' : 'var(--color-text-muted)' ?>; font-size:1.1rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;">
                    <span class="like-icon" style="font-size:1.2rem;"><?= $user_liked ? '♥' : '♡' ?></span> 
                    <span class="like-count"><?= number_format($post['likes']) ?></span>
                </button>
                
                <!-- Comment -->
                <button onclick="openReplyModal(this)" 
                    data-id="<?= $post['id'] ?>"
                    data-author-name="<?= htmlspecialchars($post['author_name']) ?>"
                    data-author-handle="<?= htmlspecialchars($post['author_name']) ?>"
                    data-author-avatar="<?= htmlspecialchars($post['author_avatar']) ?>"
                    data-time="<?= date('M d', strtotime($post['created_at'])) ?>"
                    data-content="<?= htmlspecialchars(strip_tags($post['content'])) ?>"
                    style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:1.1rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;">
                    💬 <span id="comment-count-<?= $post['id'] ?>"><?= $comment_count ?></span>
                </button>
                
                <!-- Share -->
                <button onclick="sharePost(<?= $post['id'] ?>)" style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:1.1rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;" title="Share / Copy Link">
                    🔗 Share
                </button>
                
                <!-- Report -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <button onclick="openReportModal('post', <?= $post['id'] ?>)" style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:1.1rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;" title="Report this post">
                        🚩 Report
                    </button>
                <?php endif; ?>
                
                <?php if($is_link): ?>
                    <a href="<?= htmlspecialchars($post['post_url']) ?>" target="_blank" style="color:var(--color-primary); text-decoration:none; display:flex; gap:0.4rem; align-items:center; font-size:1.1rem; white-space:nowrap;">
                        🌐 Visit Link
                    </a>
                <?php endif; ?>
            </div>
            <div style="font-size:0.9rem; color:#888; white-space:nowrap;">
                <?= date('M d, Y H:i', strtotime($post['created_at'])) ?>
            </div>
        </div>
    </div>

    <!-- Comments Section -->
    <div id="comments" style="padding-top: 2rem; border-top: 1px solid var(--color-border);">
        <h2 style="margin-bottom: 2rem;">Comments (<?= count($comments) ?>)</h2>

        <?php if (isset($_SESSION['user_id'])): ?>
            <div style="background:var(--color-surface); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border); margin-bottom: 2rem;">
                <form id="tipForm" class="ajax-comment-form">
                    <input type="hidden" name="entity_type" value="community">
                    <input type="hidden" name="entity_id" value="<?= $id ?>">
                    <input type="hidden" id="target_wallet" value="<?= htmlspecialchars($post['author_wallet'] ?? '') ?>">
                    <input type="hidden" name="tip_tx" id="tip_tx" value="">
                    <textarea name="content" class="form-control" rows="3" placeholder="Write a comment... To send a tip, tag @TipAgent <amount>. Example: @TipAgent 0.1" required style="width:100%; padding:1rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px; margin-bottom:1rem; resize:vertical;"></textarea>
                    <button type="submit" id="submitBtn" class="btn btn-primary" style="padding: 0.5rem 1.5rem;">Post Comment</button>
                </form>
            </div>
        <?php else: ?>
            <div style="margin-bottom: 2rem; padding: 1.5rem; background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); text-align:center;">
                <p style="margin-bottom: 1rem; color:var(--color-text-muted);">Please login to leave a comment.</p>
                <a href="login.php" class="btn btn-primary">Login</a>
            </div>
        <?php endif; ?>

        <div class="comments-list" style="display:flex; flex-direction:column; gap:1.5rem;">
            <div id="comments-list">
                <?php
                    // Group comments by parent_id
                    $comment_tree = [];
                    foreach ($comments as $c) {
                        $pid = $c['parent_id'] ?: 0;
                        if (!isset($comment_tree[$pid])) {
                            $comment_tree[$pid] = [];
                        }
                        $comment_tree[$pid][] = $c;
                    }
                    
                    require_once 'includes/comments_template.php';
                    if (isset($comment_tree[0])) {
                        render_comments($comment_tree, 0, 0);
                    } else {
                        echo '<p style="color:#666;">No comments yet. Be the first to start the conversation!</p>';
                    }
                ?>
            </div>
        </div>
    </div>
</div>

<script>
async function deletePost(id) {
    if (!await window.SomniaConfirm('Are you sure you want to delete this post? This action cannot be undone.')) {
        return;
    }
    
    try {
        let res = await fetch('api/delete_post.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ post_id: id })
        });
        let data = await res.json();
        
        if (data.success) {
            window.location.href = 'community.php';
        } else {
            alert(data.error || 'Failed to delete post');
        }
    } catch (e) {
        alert('An error occurred while deleting the post');
    }
}

function sharePost(id) {
    let url = window.location.origin + window.location.pathname;
    navigator.clipboard.writeText(url).then(() => {
        alert("Link copied to clipboard! You can now paste it anywhere.");
    }).catch(err => {
        alert("Failed to copy link.");
    });
}

async function toggleLike(id, btn) {
    try {
        let res = await fetch('api/like.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'entity_type=community&entity_id=' + id
        });
        let data = await res.json();

        if (data.success) {
            let icon = btn.querySelector('.like-icon');
            let countSpan = btn.querySelector('.like-count');
            let count = parseInt(countSpan.textContent.replace(/,/g, ''));

            if (data.action === 'liked') {
                icon.textContent = '♥';
                btn.style.color = 'var(--color-primary)';
                countSpan.textContent = count + 1;
            } else {
                icon.textContent = '♡';
                btn.style.color = 'var(--color-text-muted)';
                countSpan.textContent = Math.max(0, count - 1);
            }
        } else {
            if (data.error === 'Not logged in') {
                window.location.href = 'login.php';
            } else {
                alert(data.error);
            }
        }
    } catch (e) {
        console.error(e);
    }
}
</script>
<?php require_once 'includes/footer.php'; ?>

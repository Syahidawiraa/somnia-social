<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['username'])) {
    header("Location: community.php");
    exit;
}

$target_username = trim($_GET['username']);
$current_username = $_SESSION['username'] ?? '';

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$target_username]);
$user = $stmt->fetch();

if ($user && (strtolower($user['username']) === 'admin' || (isset($user['role']) && $user['role'] === 'admin'))) {
    $user = false;
}

if ($user) {
    // Get followers count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
    $stmt->execute([$user['id']]);
    $followers_count = $stmt->fetchColumn();

    // Get following count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
    $stmt->execute([$user['id']]);
    $following_count = $stmt->fetchColumn();

    $is_following = false;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$_SESSION['user_id'], $user['id']]);
        $is_following = (bool)$stmt->fetch();
    }
}

if (!$user) {
    require_once 'includes/header.php';
    echo '<div class="container" style="margin-top:6rem; text-align:center;"><h2>User not found.</h2><a href="community.php" class="btn btn-outline">Back to Community</a></div>';
    require_once 'includes/footer.php';
    exit;
}

// Fetch user's posts
$stmt = $pdo->prepare("SELECT * FROM community_feed WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$feeds = $stmt->fetchAll();

// Fetch user's replies
$stmt = $pdo->prepare("SELECT c.*, 
    n.slug as news_slug, n.title as news_title,
    e.title as event_title,
    cf.author_name as cf_author
    FROM comments c
    LEFT JOIN news n ON c.entity_type = 'news' AND c.entity_id = n.id
    LEFT JOIN events e ON c.entity_type = 'event' AND c.entity_id = e.id
    LEFT JOIN community_feed cf ON c.entity_type = 'community' AND c.entity_id = cf.id
    WHERE c.user_id = ? AND c.deleted_at IS NULL ORDER BY c.created_at DESC");
$stmt->execute([$user['id']]);
$user_replies = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 800px; margin: 6rem auto 4rem auto; position:relative; z-index:1;">
    
    <!-- Profile Header -->
    <div style="background:var(--color-surface); padding: 3rem; border-radius: 12px; border: 1px solid var(--color-border); text-align: center; margin-bottom: 2rem; position:relative;">
        <?php 
            $avatarClass = '';
            if (!empty($user['roles'])) {
                $avatarClass = RoleStyles::getAvatarClass($user['roles']);
            }
        ?>
        <div class="<?= $avatarClass ?>" style="width: 120px; height: 120px; margin: 0 auto 1rem auto; border-radius: 50%; background:#333; display:flex; align-items:center; justify-content:center; font-size:3rem; color:#fff;">
            <?php if (!empty($user['avatar'])): ?>
                <img src="uploads/<?= htmlspecialchars($user['avatar'] ?? '') ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            <?php else: ?>
                <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center;">
                    <?= htmlspecialchars(strtoupper(substr($user['username'], 0, 1))) ?>
                </div>
            <?php endif; ?>
        </div>
        <h1 style="color:var(--color-primary); margin:0 0 0.5rem 0;">
            @<?= htmlspecialchars($user['username']) ?>
            <?php if (!empty($user['roles'])) echo RoleStyles::getRoleBadge($user['roles']); ?>
        </h1>
        <?php if (!empty($user['wallet_address'])): ?>
            <div style="display:inline-flex; align-items:center; gap:0.5rem; background:rgba(0,255,204,0.1); border:1px solid var(--color-primary); padding:0.3rem 0.8rem; border-radius:15px; color:var(--color-primary); font-family:monospace; font-size:0.85rem; margin-bottom:1rem;">
                <span style="width:6px; height:6px; border-radius:50%; background:var(--color-primary); box-shadow:0 0 5px var(--color-primary);"></span>
                <?= substr($user['wallet_address'], 0, 6) . '...' . substr($user['wallet_address'], -4) ?>
            </div>
        <?php endif; ?>
        <p style="color:var(--color-text-muted); font-size:0.9rem; margin-bottom: 1.5rem;">Joined: <?= !empty($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'Recently' ?></p>
        
        <?php if (!empty($user['bio'])): ?>
            <p style="color:var(--color-text); max-width:600px; margin: 0 auto 1.5rem auto; line-height:1.6;">
                <?= nl2br(htmlspecialchars($user['bio'] ?? '')) ?>
            </p>
        <?php endif; ?>
        
        <div style="display:flex; justify-content:center; gap:2rem; margin-bottom:2rem;">
            <div style="text-align:center; cursor:pointer;" onclick="showConnections('followers', <?= $user['id'] ?>)">
                <strong id="followersCount" style="color:#fff; font-size:1.4rem; font-family:monospace;"><?= number_format($followers_count ?? 0) ?></strong> 
                <div style="color:var(--color-text-muted); font-size:0.8rem; text-transform:uppercase; letter-spacing:1px; margin-top:0.2rem;">Followers</div>
            </div>
            <div style="text-align:center; cursor:pointer;" onclick="showConnections('following', <?= $user['id'] ?>)">
                <strong style="color:#fff; font-size:1.4rem; font-family:monospace;"><?= number_format($following_count ?? 0) ?></strong> 
                <div style="color:var(--color-text-muted); font-size:0.8rem; text-transform:uppercase; letter-spacing:1px; margin-top:0.2rem;">Following</div>
            </div>
        </div>
        
        <!-- Connections Modal -->
        <div id="connectionsModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:1000; align-items:center; justify-content:center;">
            <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; width:90%; max-width:400px; max-height:80vh; display:flex; flex-direction:column; box-shadow:0 10px 25px rgba(0,0,0,0.5);">
                <div style="padding:1rem 1.5rem; border-bottom:1px solid var(--color-border); display:flex; justify-content:space-between; align-items:center;">
                    <h3 id="connectionsTitle" style="margin:0; color:#fff; text-transform:capitalize;">Followers</h3>
                    <button onclick="document.getElementById('connectionsModal').style.display='none'" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; font-size:1.5rem;">&times;</button>
                </div>
                <div id="connectionsList" style="padding:1rem; overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:1rem;">
                    <!-- Users will be injected here -->
                    <div style="text-align:center; color:var(--color-text-muted);">Loading...</div>
                </div>
            </div>
        </div>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['user_id'] == $user['id']): ?>
                <div style="display:flex; justify-content:center;">
                    <a href="profile.php" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:0.5rem; border-color: rgba(255,255,255,0.2);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        Edit Profile / Settings
                    </a>
                </div>
            <?php else: ?>
                <div style="display:flex; justify-content:center; gap:1rem; flex-wrap:wrap;">
                    <button onclick="toggleFollow('<?= htmlspecialchars($user['username']) ?>', this)" class="btn <?= $is_following ? 'btn-outline' : 'btn-primary' ?>" style="display:inline-flex; align-items:center; gap:0.5rem; min-width:120px; justify-content:center; border: 1px solid var(--color-primary);">
                        <?= $is_following ? 'Unfollow' : 'Follow' ?>
                    </button>
                    <a href="chat.php?user=<?= $user['id'] ?>" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:0.5rem; border-color: rgba(255,255,255,0.2);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        Message
                    </a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <a href="login.php" class="btn btn-outline">Login to Interact</a>
        <?php endif; ?>
    </div>

    <!-- Tabs -->
    <style>
        .tab-btn {
            background: transparent;
            border: none;
            color: var(--color-text-muted);
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: bold;
            font-family: var(--font-main);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }
        .tab-btn:hover { color: #fff; }
        .tab-btn.active {
            color: var(--color-primary);
            border-bottom: 2px solid var(--color-primary);
        }
    </style>
    <div style="display:flex; border-bottom:1px solid #222; margin-bottom: 2rem;">
        <button class="tab-btn active" id="btn-tab-posts" onclick="switchTab('posts')">Posts (<?= count($feeds) ?>)</button>
        <button class="tab-btn" id="btn-tab-replies" onclick="switchTab('replies')">Replies (<?= count($user_replies) ?>)</button>
    </div>

    <!-- Posts Tab -->
    <div id="tab-posts">
        <?php if (count($feeds) > 0): ?>
            <div class="eco-grid">
                <?php foreach ($feeds as $feed): ?>
                    <?php 
                        $is_link = !empty($feed['post_url']); 
                        // Check if user liked this post
                        $user_liked = false;
                        if (isset($_SESSION['user_id'])) {
                            $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND entity_type = 'community' AND entity_id = ?");
                            $stmt->execute([$_SESSION['user_id'], $feed['id']]);
                            $user_liked = (bool)$stmt->fetch();
                        }
                        // Get comment count
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE entity_type = 'community' AND entity_id = ?");
                        $stmt->execute([$feed['id']]);
                        $comment_count = $stmt->fetchColumn();
                    ?>
                    <div class="eco-card" style="height:550px; padding:0; display:flex; flex-direction:column; text-decoration:none; overflow:hidden; cursor:pointer;" id="post-<?= $feed['id'] ?>" onclick="if(event.target.closest('a') || event.target.closest('button')) return; window.location.href='community_post.php?id=<?= $feed['id'] ?>'">
                        <!-- Header -->
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; padding: 1.5rem 1.5rem 0 1.5rem; flex-shrink: 0;">
                            <a href="user.php?username=<?= urlencode($feed['author_handle']) ?>" style="display:flex; gap:1rem; align-items:center; text-decoration:none; color:inherit; position:relative; z-index:2;">
                                <?php 
                                    $feedAvatarClass = '';
                                    if (!empty($user['roles'])) {
                                        $feedAvatarClass = RoleStyles::getAvatarClass($user['roles']);
                                    }
                                ?>
                                <div class="<?= $feedAvatarClass ?>" style="width: 48px; height: 48px; font-size:1.2rem; display:flex; align-items:center; justify-content:center; border-radius:50%; background:#333;">
                                    <?php if (!empty($feed['author_avatar'])): ?>
                                        <img src="uploads/<?= htmlspecialchars($feed['author_avatar'] ?? '') ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                                    <?php else: ?>
                                        <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff;">
                                            <?= strtoupper(substr($feed['author_name'], 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="feed-author-name" style="font-weight:bold; font-size:1.1rem; color:#fff;"><?= htmlspecialchars($feed['author_name']) ?></div>
                                    <div class="feed-author-handle" style="font-size:0.9rem; color:#666;">@<?= htmlspecialchars($feed['author_handle']) ?></div>
                                </div>
                            </a>
                            <div style="display:flex; gap:0.5rem; align-items:center;">
                                <span class="eco-card-cat" style="font-size: 0.7rem; color:var(--color-primary); border: 1px solid rgba(0, 255, 204, 0.2); padding: 0.2rem 0.5rem; border-radius: 4px; text-transform: uppercase;"><?= htmlspecialchars($feed['type']) ?></span>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $feed['user_id']): ?>
                                    <button onclick="deletePost(<?= $feed['id'] ?>)" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; display:flex; align-items:center; padding:0 0.2rem;" title="Delete Post">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" onmouseover="this.style.stroke='#ff3333'" onmouseout="this.style.stroke='currentColor'"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Content -->
                        <div style="padding: 1.5rem; color:#ddd; line-height:1.6; flex: 1; overflow: hidden; display: flex; flex-direction: column;">
                            <div>
                                <?php
                                    $raw_text = htmlspecialchars($feed['content'] ?? '');
                                    $is_truncated = false;
                                    if (mb_strlen($raw_text) > 250) {
                                        $raw_text = mb_substr($raw_text, 0, 250) . '...';
                                        $is_truncated = true;
                                    }
                                    // Parse mentions
                                    $text = preg_replace('/@([a-zA-Z0-9_]+)/', '<a href="user.php?username=$1" style="color:var(--color-primary); text-decoration:none; font-weight:bold;">@$1</a>', $raw_text);
                                    echo nl2br($text);
                                ?>
                            </div>
                            <?php if ($is_truncated): ?>
                                <div style="margin-top: auto; padding-top: 1rem;">
                                    <a href="community_post.php?id=<?= $feed['id'] ?>" style="color:var(--color-primary); text-decoration:none; font-size:0.9rem; font-weight:bold;">Read more &rarr;</a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Media Attachment -->
                        <?php if ($feed['image']): ?>
                            <div style="padding: 0 1.5rem 1.5rem 1.5rem; flex-shrink: 0;">
                                <?php 
                                    $ext = strtolower(pathinfo($feed['image'], PATHINFO_EXTENSION)); 
                                    if (in_array($ext, ['mp4', 'webm', 'ogg'])):
                                ?>
                                    <video src="uploads/<?= htmlspecialchars($feed['image'] ?? '') ?>" controls style="width:100%; height:180px; object-fit:cover; border-radius:4px; border:1px solid #222;"></video>
                                <?php else: ?>
                                    <img src="uploads/<?= htmlspecialchars($feed['image'] ?? '') ?>" style="width:100%; height:180px; object-fit:cover; border-radius:4px; border:1px solid #222;">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Footer Actions -->
                        <div class="eco-card-metrics" style="padding: 1rem 1.5rem; background:rgba(0,0,0,0.2); margin-top: auto; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                            <div style="display:flex; gap:1.2rem; flex-wrap:wrap;">
                                <!-- Like -->
                                <button onclick="toggleLike(<?= $feed['id'] ?>, this)" style="background:transparent; padding:0; border:none; color:<?= $user_liked ? 'var(--color-primary)' : 'var(--color-text-muted)' ?>; font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;">
                                    <span class="like-icon" style="font-size:1.1rem;"><?= $user_liked ? '♥' : '♡' ?></span> 
                                    <span class="like-count"><?= number_format($feed['likes']) ?></span>
                                </button>
                                
                                <!-- Comment -->
                                <button onclick="openReplyModal(this)" 
                                    data-id="<?= $feed['id'] ?>"
                                    data-author-name="<?= htmlspecialchars($feed['author_name'] ?? '') ?>"
                                    data-author-handle="<?= htmlspecialchars($feed['author_handle'] ?? '') ?>"
                                    data-author-avatar="<?= htmlspecialchars($feed['author_avatar'] ?? '') ?>"
                                    data-time="<?= date('M d', strtotime($feed['created_at'])) ?>"
                                    data-content="<?= htmlspecialchars(strip_tags($feed['content'] ?? '')) ?>"
                                    style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;">
                                    💬 <span id="comment-count-<?= $feed['id'] ?>"><?= $comment_count ?></span>
                                </button>
                                
                                <!-- Share -->
                                <button onclick="sharePost(<?= $feed['id'] ?>)" style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;" title="Share / Copy Link">
                                    🔗 Share
                                </button>
                                
                                <?php if($is_link): ?>
                                    <a href="<?= htmlspecialchars($feed['post_url'] ?? '') ?>" target="_blank" style="color:var(--color-primary); text-decoration:none; display:flex; gap:0.4rem; align-items:center; font-size:0.95rem; white-space:nowrap;">
                                        🌐 Visit Link
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:0.85rem; color:#888; white-space:nowrap;">
                                <?= date('M d, H:i', strtotime($feed['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align:center; padding: 4rem; background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px;">
                <p style="color:var(--color-text-muted); font-size:1.1rem;">This user hasn't posted anything yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Replies Tab -->
    <div id="tab-replies" style="display:none;">
        <?php if (count($user_replies) > 0): ?>
            <div class="eco-grid">
                <?php foreach ($user_replies as $reply): ?>
                    <?php
                        $url = '#';
                        $context = 'Unknown';
                        if ($reply['entity_type'] == 'news' && !empty($reply['news_slug'])) {
                            $url = 'article.php?slug=' . urlencode($reply['news_slug']) . '#comments';
                            $context = 'Replied on News: ' . htmlspecialchars($reply['news_title'] ?? '');
                        } elseif ($reply['entity_type'] == 'event' && !empty($reply['entity_id'])) {
                            $url = 'event_detail.php?id=' . $reply['entity_id'] . '#comments';
                            $context = 'Replied on Event: ' . htmlspecialchars($reply['event_title'] ?? '');
                        } elseif ($reply['entity_type'] == 'community' && !empty($reply['entity_id'])) {
                            $url = 'community_post.php?id=' . $reply['entity_id'] . '#comments';
                            $context = 'Replied on Community Post by @' . htmlspecialchars($reply['cf_author'] ?? '');
                        }
                    ?>
                    <div href="<?= $url ?>" class="eco-card" id="reply-<?= $reply['id'] ?>" style="padding:1.5rem; display:flex; flex-direction:column; text-decoration:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                            <a href="<?= $url ?>" style="font-size:0.8rem; color:var(--color-primary); font-weight:bold; text-decoration:none; display:block;">
                                <?= $context ?>
                            </a>
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $reply['user_id']): ?>
                                <button onclick="deleteReply(<?= $reply['id'] ?>)" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; padding:0 0.2rem;" title="Delete Reply">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" onmouseover="this.style.stroke='#ff3333'" onmouseout="this.style.stroke='currentColor'"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div style="color:#ddd; line-height:1.5; flex:1; margin-bottom:1rem; word-break: break-all;">
                            <?php 
                                $content = htmlspecialchars($reply['content'] ?? '');
                                $content = preg_replace('/@([a-zA-Z0-9_]+)/', '<span style="color:var(--color-primary); font-weight:bold;">@$1</span>', $content);
                                $content = preg_replace('/`(.*?)`/', '<code style="background:rgba(0,0,0,0.3); padding:0.2rem 0.4rem; border-radius:4px; font-family:monospace; color:var(--color-primary); word-break: break-all;">$1</code>', $content);
                                echo nl2br($content);
                            ?>
                        </div>
                        <div style="font-size:0.8rem; color:var(--color-text-muted); border-top:1px solid #222; padding-top:0.8rem;">
                            <a href="<?= $url ?>" style="color:var(--color-text-muted); text-decoration:none;">
                                <?= date('M d, Y H:i', strtotime($reply['created_at'])) ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align:center; padding: 4rem; background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px;">
                <p style="color:var(--color-text-muted); font-size:1.1rem;">This user hasn't made any replies yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function switchTab(tab) {
    document.getElementById('tab-posts').style.display = (tab === 'posts') ? 'block' : 'none';
    document.getElementById('tab-replies').style.display = (tab === 'replies') ? 'block' : 'none';
    
    document.getElementById('btn-tab-posts').className = (tab === 'posts') ? 'tab-btn active' : 'tab-btn';
    document.getElementById('btn-tab-replies').className = (tab === 'replies') ? 'tab-btn active' : 'tab-btn';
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
        alert("Error liking post");
    }
}

function sharePost(id) {
    let url = window.location.origin + window.location.pathname.replace('user.php', '') + 'community_post.php?id=' + id;
    navigator.clipboard.writeText(url).then(() => {
        alert("Link copied to clipboard!");
    }).catch(err => {
        alert("Failed to copy link.");
    });
}

async function showConnections(type, userId) {
    const modal = document.getElementById('connectionsModal');
    const title = document.getElementById('connectionsTitle');
    const list = document.getElementById('connectionsList');
    
    title.textContent = type === 'followers' ? 'Followers' : 'Following';
    list.innerHTML = '<div style="text-align:center; color:var(--color-text-muted);">Loading...</div>';
    modal.style.display = 'flex';
    
    try {
        const res = await fetch(`api/get_connections.php?user_id=${userId}&type=${type}`);
        const data = await res.json();
        
        list.innerHTML = '';
        
        if (data.success) {
            if (data.users.length === 0) {
                list.innerHTML = '<div style="text-align:center; color:var(--color-text-muted); padding: 2rem 0;">No users found.</div>';
            } else {
                data.users.forEach(u => {
                    const a = document.createElement('a');
                    a.href = `user.php?username=${encodeURIComponent(u.username)}`;
                    a.style.display = 'flex';
                    a.style.alignItems = 'center';
                    a.style.gap = '1rem';
                    a.style.textDecoration = 'none';
                    a.style.padding = '0.5rem';
                    a.style.borderRadius = '8px';
                    a.style.transition = 'background 0.2s';
                    a.onmouseover = () => a.style.background = 'rgba(0,255,204,0.1)';
                    a.onmouseout = () => a.style.background = 'transparent';
                    
                    let avatarHtml = '';
                    if (u.avatar) {
                        const avatarUrl = u.avatar.startsWith('http') ? u.avatar : 'uploads/' + u.avatar;
                        avatarHtml = `<img src="${avatarUrl}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">`;
                    } else {
                        avatarHtml = `<div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff;">${u.username.charAt(0).toUpperCase()}</div>`;
                    }
                    
                    let avatarClass = 'role-avatar';
                    if (u.roles) {
                        if (u.roles.includes('Somnia Team')) avatarClass += ' role-border-team';
                        else if (u.roles.includes('Somnia Guardian')) avatarClass += ' role-border-guardian';
                        else if (u.roles.includes('Builder')) avatarClass += ' role-border-builder';
                        else if (u.roles.includes('Art Core')) avatarClass += ' role-border-artcore';
                        else if (u.roles.includes('OG Somniac')) avatarClass += ' role-border-og';
                    }
                    
                    a.innerHTML = `
                        <div class="${avatarClass}" style="width:40px; height:40px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center; font-weight:bold; color:#fff; flex-shrink:0;">
                            ${avatarHtml}
                        </div>
                        <div style="overflow:hidden;">
                            <div style="color:#fff; font-weight:bold; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">@${u.username}</div>
                            ${u.bio ? `<div style="color:var(--color-text-muted); font-size:0.8rem; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">${u.bio}</div>` : ''}
                        </div>
                    `;
                    list.appendChild(a);
                });
            }
        } else {
            list.innerHTML = `<div style="text-align:center; color:#ff3333;">${data.error || 'Failed to load connections'}</div>`;
        }
    } catch (e) {
        list.innerHTML = `<div style="text-align:center; color:#ff3333;">Network error</div>`;
    }
}

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('connectionsModal');
    if (e.target === modal) {
        modal.style.display = 'none';
    }
});

async function toggleFollow(username, btn) {
    const originalText = btn.textContent;
    btn.textContent = '...';
    btn.disabled = true;
    
    try {
        const res = await fetch('api/follow.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({target_username: username})
        });
        const data = await res.json();
        
        if (data.success) {
            document.getElementById('followersCount').textContent = new Intl.NumberFormat().format(data.follower_count);
            if (data.status === 'followed') {
                btn.textContent = 'Unfollow';
                btn.className = 'btn btn-outline';
            } else {
                btn.textContent = 'Follow';
                btn.className = 'btn btn-primary';
            }
        } else {
            alert(data.error);
            btn.textContent = originalText;
        }
    } catch (e) {
        alert('Error communicating with server.');
        btn.textContent = originalText;
    }
    btn.disabled = false;
}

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
            let card = document.getElementById('post-' + id);
            if (card) card.remove();
        } else {
            alert(data.error || 'Failed to delete post');
        }
    } catch (e) {
        alert('An error occurred while deleting the post');
    }
}

async function deleteReply(id) {
    if (!await window.SomniaConfirm('Are you sure you want to delete this reply?')) {
        return;
    }
    
    try {
        let res = await fetch('api/delete_comment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ comment_id: id })
        });
        let data = await res.json();
        
        if (data.success) {
            let card = document.getElementById('reply-' + id);
            if (card) card.remove();
        } else {
            alert(data.error || 'Failed to delete reply');
        }
    } catch (e) {
        alert('An error occurred while deleting the reply');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
session_start();
require_once 'config/db.php';

$q = trim($_GET['q'] ?? '');
if (empty($q)) {
    header("Location: community.php");
    exit;
}

$like_q = "%$q%";

// Search users
$stmt_users = $pdo->prepare("SELECT id, username, avatar, bio FROM users WHERE username LIKE ? LIMIT 20");
$stmt_users->execute([$like_q]);
$users = $stmt_users->fetchAll();

// Search community posts
$stmt_posts = $pdo->prepare("
    SELECT c.*, u.username as author_name, u.username as author_handle, u.avatar as author_avatar
    FROM community_feed c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.content LIKE ? 
    ORDER BY c.created_at DESC 
    LIMIT 30
");
$stmt_posts->execute([$like_q]);
$posts = $stmt_posts->fetchAll();

// Search news
$stmt_news = $pdo->prepare("SELECT id, title, slug, image, created_at, category FROM news WHERE title LIKE ? LIMIT 20");
$stmt_news->execute([$like_q]);
$news = $stmt_news->fetchAll();

// Search ecosystem
$stmt_eco = $pdo->prepare("SELECT id, title, category, image, description FROM ecosystem_projects WHERE title LIKE ? LIMIT 20");
$stmt_eco->execute([$like_q]);
$ecosystem = $stmt_eco->fetchAll();

// Search events
$stmt_events = $pdo->prepare("SELECT id, title, type, image, start_date FROM events WHERE title LIKE ? LIMIT 20");
$stmt_events->execute([$like_q]);
$events = $stmt_events->fetchAll();

// Search replies
$stmt_replies = $pdo->prepare("
    SELECT c.*, u.username as author_handle, u.avatar as author_avatar
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.content LIKE ? AND c.entity_type = 'community' 
    ORDER BY c.created_at DESC 
    LIMIT 30
");
$stmt_replies->execute([$like_q]);
$replies = $stmt_replies->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 1000px; margin: 6rem auto 4rem auto; position:relative; z-index:1;">
    <h1 style="color:var(--color-primary); margin-bottom: 2rem;">Search Results for "<?= htmlspecialchars($q) ?>"</h1>

    <?php if (count($users) == 0 && count($posts) == 0 && count($news) == 0 && count($ecosystem) == 0 && count($events) == 0 && count($replies) == 0): ?>
        <div style="text-align: center; color: var(--color-text-muted); padding: 4rem; border: 1px dashed var(--color-border); border-radius: 8px;">
            No results found matching your query.
        </div>
    <?php endif; ?>

    <?php if (count($users) > 0): ?>
        <h2 style="margin-bottom: 1.5rem; color:#fff;">Users</h2>
        <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 4rem;">
            <?php foreach ($users as $u): ?>
                <a href="user.php?username=<?= urlencode($u['username']) ?>" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; padding:1.5rem; text-decoration:none; color:inherit; display:flex; align-items:center; gap:1rem; transition:transform 0.2s, border-color 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.borderColor='var(--color-primary)'" onmouseout="this.style.transform='none'; this.style.borderColor='var(--color-border)'">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: #333; overflow: hidden; display:flex; align-items:center; justify-content:center; font-size:1.5rem; flex-shrink:0;">
                        <?php if (!empty($u['avatar'])): ?>
                            <img src="uploads/<?= htmlspecialchars($u['avatar']) ?>" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div style="overflow:hidden;">
                        <div style="font-weight:bold; font-size:1.1rem; color:#fff; text-overflow:ellipsis; white-space:nowrap; overflow:hidden;">@<?= htmlspecialchars($u['username']) ?></div>
                        <?php if (!empty($u['bio'])): ?>
                            <div style="font-size:0.85rem; color:var(--color-text-muted); text-overflow:ellipsis; white-space:nowrap; overflow:hidden; margin-top:0.2rem;">
                                <?= htmlspecialchars($u['bio']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (count($posts) > 0): ?>
        <h2 style="margin-bottom: 1.5rem; color:#fff;">Community Posts</h2>
        <div class="eco-grid">
            <?php foreach ($posts as $feed): ?>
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
                <div class="eco-card" style="height:550px; padding:0; display:flex; flex-direction:column; text-decoration:none; overflow:hidden;" id="post-<?= $feed['id'] ?>">
                    <!-- Header -->
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; padding: 1.5rem 1.5rem 0 1.5rem; flex-shrink: 0;">
                        <div style="display:flex; gap:1rem; align-items:center;">
                            <a href="user.php?username=<?= urlencode($feed['author_handle']) ?>" style="text-decoration:none; display:flex; gap:1rem; align-items:center;">
                                <div class="feed-avatar" style="width: 48px; height: 48px; font-size:1.2rem; overflow:hidden; display:flex; align-items:center; justify-content:center; border-radius:50%; background:#333;">
                                    <?php if (!empty($feed['author_avatar'])): ?>
                                        <img src="uploads/<?= htmlspecialchars($feed['author_avatar']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                    <?php else: ?>
                                        <?= strtoupper(substr($feed['author_name'] ?? 'S', 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="feed-author-name" style="font-weight:bold; font-size:1.1rem; color:#fff;"><?= htmlspecialchars($feed['author_name'] ?? 'Unknown') ?></div>
                                    <div class="feed-author-handle" style="font-size:0.9rem; color:#666;">@<?= htmlspecialchars($feed['author_handle'] ?? 'unknown') ?></div>
                                </div>
                            </a>
                        </div>
                        <div style="display:flex; gap:0.5rem; align-items:center;">
                            <span class="eco-card-cat" style="font-size: 0.7rem; color:var(--color-primary); border: 1px solid rgba(0, 255, 204, 0.2); padding: 0.2rem 0.5rem; border-radius: 4px; text-transform: uppercase;"><?= htmlspecialchars($feed['type'] ?? 'POST') ?></span>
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
                                $raw_text = htmlspecialchars($feed['content']);
                                $is_truncated = false;
                                if (mb_strlen($raw_text) > 250) {
                                    $raw_text = mb_substr($raw_text, 0, 250) . '...';
                                    $is_truncated = true;
                                }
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
                    <?php if (!empty($feed['image'])): ?>
                        <div style="padding: 0 1.5rem 1.5rem 1.5rem; flex-shrink: 0;">
                            <?php 
                                $ext = strtolower(pathinfo($feed['image'], PATHINFO_EXTENSION)); 
                                if (in_array($ext, ['mp4', 'webm', 'ogg'])):
                            ?>
                                <video src="uploads/<?= htmlspecialchars($feed['image']) ?>" controls style="width:100%; height:180px; object-fit:cover; border-radius:4px; border:1px solid #222;"></video>
                            <?php else: ?>
                                <img src="uploads/<?= htmlspecialchars($feed['image']) ?>" style="width:100%; height:180px; object-fit:cover; border-radius:4px; border:1px solid #222;">
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Footer -->
                    <div class="eco-card-metrics" style="padding: 1rem 1.5rem; background:rgba(0,0,0,0.2); margin-top: auto; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                        <div style="display:flex; gap:1.2rem; flex-wrap:wrap;">
                            <a href="community_post.php?id=<?= $feed['id'] ?>" style="color:var(--color-text-muted); text-decoration:none; display:flex; gap:0.4rem; align-items:center; font-size:0.95rem;">
                                💬 <?= $comment_count ?>
                            </a>
                            <a href="community_post.php?id=<?= $feed['id'] ?>" style="color:<?= $user_liked ? 'var(--color-primary)' : 'var(--color-text-muted)' ?>; text-decoration:none; display:flex; gap:0.4rem; align-items:center; font-size:0.95rem;">
                                <span class="like-icon" style="font-size:1.1rem;"><?= $user_liked ? '♥' : '♡' ?></span> 
                                <span class="like-count"><?= number_format($feed['likes'] ?? 0) ?></span>
                            </a>
                        </div>
                        <div style="font-size:0.85rem; color:#888;">
                            <?= date('M d, H:i', strtotime($feed['created_at'])) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (count($replies) > 0): ?>
        <h2 style="margin-bottom: 1.5rem; color:#fff;">Replies</h2>
        <div style="display:flex; flex-direction:column; gap:1rem; margin-bottom: 4rem;">
            <?php foreach ($replies as $r): ?>
                <a href="community_post.php?id=<?= $r['entity_id'] ?>" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; padding:1.5rem; text-decoration:none; color:inherit; display:flex; flex-direction:column; gap:0.5rem; transition:border-color 0.2s;" onmouseover="this.style.borderColor='var(--color-primary)'" onmouseout="this.style.borderColor='var(--color-border)'">
                    <div style="font-size:0.9rem; color:var(--color-primary);">Reply by @<?= htmlspecialchars($r['author_handle']) ?></div>
                    <div style="color:#ddd; line-height:1.5;">
                        <?= nl2br(htmlspecialchars(mb_strimwidth($r['content'], 0, 150, '...'))) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (count($news) > 0): ?>
        <h2 style="margin-bottom: 1.5rem; color:#fff;">News Articles</h2>
        <div class="eco-grid" style="margin-bottom: 4rem;">
            <?php foreach ($news as $n): ?>
                <a href="article.php?slug=<?= urlencode($n['slug']) ?>" class="eco-card" style="text-decoration:none;">
                    <?php if (!empty($n['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($n['image']) ?>" style="width:100%; height:160px; object-fit:cover; border-radius:4px; margin-bottom:1rem;">
                    <?php endif; ?>
                    <div class="eco-card-cat"><?= htmlspecialchars($n['category']) ?></div>
                    <h3 style="color:#fff; margin-bottom:0.5rem;"><?= htmlspecialchars($n['title']) ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (count($ecosystem) > 0): ?>
        <h2 style="margin-bottom: 1.5rem; color:#fff;">Ecosystem Projects</h2>
        <div class="eco-grid" style="margin-bottom: 4rem;">
            <?php foreach ($ecosystem as $e): ?>
                <a href="ecosystem.php?q=<?= urlencode($e['title']) ?>" class="eco-card" style="text-decoration:none;">
                    <?php if (!empty($e['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($e['image']) ?>" style="width:100%; height:160px; object-fit:cover; border-radius:4px; margin-bottom:1rem;">
                    <?php endif; ?>
                    <div class="eco-card-cat"><?= htmlspecialchars($e['category']) ?></div>
                    <h3 style="color:#fff; margin-bottom:0.5rem;"><?= htmlspecialchars($e['title']) ?></h3>
                    <div style="color:#aaa; font-size:0.9rem;"><?= htmlspecialchars(mb_strimwidth($e['description'] ?? '', 0, 100, '...')) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (count($events) > 0): ?>
        <h2 style="margin-bottom: 1.5rem; color:#fff;">Events</h2>
        <div class="eco-grid" style="margin-bottom: 4rem;">
            <?php foreach ($events as $ev): ?>
                <a href="event_detail.php?id=<?= $ev['id'] ?>" class="eco-card" style="text-decoration:none;">
                    <?php if (!empty($ev['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($ev['image']) ?>" style="width:100%; height:160px; object-fit:cover; border-radius:4px; margin-bottom:1rem;">
                    <?php endif; ?>
                    <div class="eco-card-cat"><?= htmlspecialchars($ev['type']) ?></div>
                    <h3 style="color:#fff; margin-bottom:0.5rem;"><?= htmlspecialchars($ev['title']) ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
            let card = document.getElementById('post-' + id);
            if (card) card.remove();
        } else {
            alert(data.error || 'Failed to delete post');
        }
    } catch (e) {
        alert('An error occurred while deleting the post');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>

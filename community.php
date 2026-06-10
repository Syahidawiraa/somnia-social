<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// Handle user posting to feed
$post_error = '';
$post_success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['post_feed']) && isset($_SESSION['user_id'])) {
    $content = trim($_POST['content']);
    $user_id = $_SESSION['user_id'];

    if (empty($content)) {
        $post_error = "Post content cannot be empty.";
    } else {
        // Get user details
        $stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        $author_name = $user['username'];
        $author_handle = strtolower($user['username']);
        $author_avatar = $user['avatar'];
        $type = 'User Post';

        $mediaFile = null;
        if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'webm', 'ogg'];
            if (in_array($ext, $allowed)) {
                $mediaFile = uniqid('media_') . '.' . $ext;
                if (!is_dir('uploads')) mkdir('uploads', 0777, true);
                move_uploaded_file($_FILES['media']['tmp_name'], 'uploads/' . $mediaFile);
            }
        }

        $stmt = $pdo->prepare("INSERT INTO community_feed (user_id, author_name, author_handle, type, content, author_avatar, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $author_name, $author_handle, $type, $content, $author_avatar, $mediaFile])) {
            $new_post_id = $pdo->lastInsertId();
            $post_success = "Your post has been published!";
            
            require_once 'includes/Notifications.php';
            Notifications::parseMentionsAndNotify($pdo, $content, $user_id, 'community', $new_post_id);
            
            if (stripos($content, '@SquadBuilder') !== false) {
                require_once 'includes/SomniaAgent.php';
                $stmtAgent = $pdo->query("SELECT id FROM users WHERE username = 'SomniaAgent'");
                $agentId = $stmtAgent->fetchColumn();
                
                if ($agentId) {
                    $workerScript = realpath(__DIR__ . '/api/squad_worker.php');
                    $payload = base64_encode(json_encode([
                        'agent_id' => $agentId,
                        'content' => $content,
                        'entity_type' => 'community',
                        'entity_id' => $new_post_id,
                        'parent_id' => null
                    ]));
                    $cmd = "start /B php " . escapeshellarg($workerScript) . " " . escapeshellarg($payload);
                    popen($cmd, "r");
                }
            }

            // Redirect to clear POST data
            header("Location: community.php?posted=1");
            exit;
        } else {
            $post_error = "Failed to publish post.";
        }
    }
}

if (isset($_GET['posted']) && $_GET['posted'] == 1) {
    $post_success = "Your post has been published!";
}

// Fetch Feed
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$feedQuery = "SELECT f.*, u.roles FROM community_feed f LEFT JOIN users u ON f.user_id = u.id ";
$feedParams = [];
if ($search) {
    $feedQuery .= " WHERE f.content LIKE :search OR f.author_name LIKE :search2 ";
    $feedParams[':search'] = $search . "%";
    $feedParams[':search2'] = $search . "%";
}
$feedQuery .= " ORDER BY f.created_at DESC";
$stmt = $pdo->prepare($feedQuery);
$stmt->execute($feedParams);
$feeds = $stmt->fetchAll();

// Fetch Top 3 Creators
$stmt = $pdo->query("
    SELECT u.*, COUNT(f.id) as post_count 
    FROM users u 
    LEFT JOIN community_feed f ON u.id = f.user_id 
    WHERE u.hide_from_leaderboard = 0
    GROUP BY u.id 
    ORDER BY 
        CASE WHEN u.custom_rank IS NOT NULL THEN 0 ELSE 1 END ASC,
        u.custom_rank ASC,
        post_count DESC, 
        u.id ASC 
    LIMIT 3
");
$top_3_creators = $stmt->fetchAll();

// Fetch All Prediction Markets
$pm_stmt = $pdo->query("SELECT * FROM prediction_markets ORDER BY id DESC");
$prediction_markets = $pm_stmt->fetchAll(PDO::FETCH_ASSOC);

$current_user_wallet = '';
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT wallet_address FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $current_user_wallet = $stmt->fetchColumn() ?: '';
}

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem; position:relative;">
    <div class="eco-hero-bg"></div>

    <div class="eco-header">
        <h1 class="eco-title">Community Hub</h1>
        <p class="eco-subtitle">
            The heartbeat of Somnia. See what the ecosystem is talking about and connect with top creators.
        </p>
    </div>

    <!-- Top Creators Section -->
    <h2 class="page-section-title" style="margin-top: 2rem; margin-bottom: 2rem; position:relative; z-index:1;">Top 3 Creators</h2>
    <div class="eco-grid" style="margin-bottom: 4rem;">
        <?php if (count($top_3_creators) > 0): ?>
            <?php foreach ($top_3_creators as $creator): ?>
                <a href="user.php?username=<?= urlencode($creator['username']) ?>" class="eco-card" style="flex-direction:row; align-items:center; height:auto;">
                    <?php
                        $creatorClass = RoleStyles::getAvatarClass($creator['roles'] ?? '');
                    ?>
                    <div class="<?= $creatorClass ?>" style="width: 80px; height: 80px; margin: 1.5rem; flex-shrink: 0; background:#333; display:flex; align-items:center; justify-content:center; border-radius:50%;">
                        <?php if ($creator['avatar']): ?>
                            <img src="uploads/<?= htmlspecialchars($creator['avatar']) ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:2rem;">
                                <?= strtoupper(substr($creator['username'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info" style="padding: 1.5rem 1.5rem 1.5rem 0;">
                        <h3 class="eco-card-title" style="margin-bottom: 0.5rem;"><?= htmlspecialchars($creator['username']) ?></h3>
                        <?php if (!empty($creator['roles'])): ?>
                        <div class="eco-status-badge live" style="position:relative; top:0; right:0; display:inline-flex; <?= strpos($creator['roles'], 'OG Somniac') !== false ? 'color:#b026ff; border-color:rgba(176,38,255,0.2);' : '' ?>">
                            <div class="eco-status-dot" style="<?= strpos($creator['roles'], 'OG Somniac') !== false ? 'background:#b026ff; box-shadow:0 0 5px #b026ff;' : '' ?>"></div>
                            <?= htmlspecialchars(explode(',', $creator['roles'])[0]) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:var(--color-text-muted); text-align: left; grid-column:1/-1;">No top creators listed yet.</p>
        <?php endif; ?>
    </div>
    
    <div style="text-align: center; margin-bottom: 4rem;">
        <a href="top_creators.php" class="btn btn-primary" style="padding: 0.8rem 2rem; font-weight: bold; border-radius: 25px; text-decoration: none;">View Detail Top 100</a>
    </div>

    <!-- Prediction Markets Section -->
    <?php if (count($prediction_markets) > 0): ?>
    <h2 class="page-section-title" style="margin-top: 2rem; margin-bottom: 2rem; position:relative; z-index:1;">Prediction Markets (Beta)</h2>
    <div class="eco-grid" style="margin-bottom: 4rem;">
        <?php foreach ($prediction_markets as $pm): ?>
            <div class="eco-card" style="display:flex; flex-direction:column; padding:1.5rem; height:auto; cursor:pointer;" onclick="if(event.target.closest('button')) return; window.location.href='market_detail.php?id=<?= $pm['id'] ?>'">
                <h3 style="margin-bottom: 1rem; font-size:1.2rem;"><a href="market_detail.php?id=<?= $pm['id'] ?>" style="color:inherit; text-decoration:none;"><?= htmlspecialchars($pm['title']) ?></a></h3>
                
                <div style="font-size:0.85rem; color:var(--color-text-muted); margin-bottom:1rem; flex:1;">
                    <i class="fas fa-clock"></i> Ends: <?= date('M d, Y H:i', strtotime($pm['end_date']) + 7*3600) ?> WIB<br>
                    <i class="fas fa-link"></i> Source: <?= htmlspecialchars($pm['oracle_source']) ?><br>
                    <i class="fas fa-chart-bar"></i> Vol: $<?= number_format($pm['total_volume'], 2) ?>
                </div>

                <?php if ($pm['status'] === 'active'): ?>
                <div style="display:flex; gap:1rem; margin-bottom: 1rem;">
                    <button onclick="tradeMarket(<?= $pm['id'] ?>, 'YES', <?= $pm['yes_price'] ?>)" class="btn" style="flex:1; background:#fff; color:#000; border:1px solid #ccc; font-weight:bold;">
                        YES <br> <span style="font-size:0.8em; font-weight:normal;">$<?= number_format($pm['yes_price'], 4) ?></span>
                    </button>
                    <button onclick="tradeMarket(<?= $pm['id'] ?>, 'NO', <?= $pm['no_price'] ?>)" class="btn" style="flex:1; background:#000; color:#fff; border:1px solid #444; font-weight:bold;">
                        NO <br> <span style="font-size:0.8em; font-weight:normal;">$<?= number_format($pm['no_price'], 4) ?></span>
                    </button>
                </div>
                
                <button onclick="askPredictorAgent(this, <?= $pm['id'] ?>, `<?= htmlspecialchars($pm['title'], ENT_QUOTES) ?>`)" class="btn btn-primary" style="width:100%; background:rgba(0,255,204,0.1); color:var(--color-primary); border:none; margin-top:auto;">
                    <i class="fas fa-robot"></i> Ask Predictor Agent
                </button>
                <?php elseif ($pm['status'] === 'resolved'): ?>
                <div style="display:flex; justify-content:center; align-items:center; background:rgba(0,255,204,0.1); border-radius:8px; padding:1rem; margin-bottom:1rem; margin-top:auto; font-weight:bold; color:var(--color-primary); border:1px solid rgba(0,255,204,0.5);">
                    <i class="fas fa-check-circle" style="margin-right:0.5rem;"></i> ENDED - WINNER: <?= $pm['final_outcome'] ?>
                </div>
                <?php else: ?>
                <div style="display:flex; justify-content:center; align-items:center; background:rgba(255,255,255,0.1); border-radius:8px; padding:1rem; margin-bottom:1rem; margin-top:auto; font-weight:bold; color:#ffcc00; border:1px solid rgba(255,204,0,0.5);">
                    <i class="fas fa-lock" style="margin-right:0.5rem;"></i> TRADING CLOSED
                </div>
                <div style="text-align:center; font-size:0.9rem; color:var(--color-text-muted);">
                    Waiting for Oracle confirmation...
                </div>
                <?php endif; ?>
                <div class="agent-prediction-box" style="display:none; margin-top:1rem; font-size:0.9rem; padding:1rem; background:rgba(255,255,255,0.05); border-radius:8px; white-space:pre-wrap;"></div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Community Feed Section -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem; position:relative; z-index:1;">
        <h2 class="page-section-title" style="margin:0;">Live Feed</h2>
        <input type="text" name="q" class="live-search-input form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search feed..." style="max-width:300px; border-radius:20px;">
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem; margin-bottom: 2rem; position:relative; z-index:1;">
            <h3 style="margin-top:0; color:var(--color-primary);">Create a Post</h3>
            <?php if ($post_error): ?>
                <div class="alert alert-error" style="background:rgba(255,51,51,0.1); border:1px solid #ff3333; color:#ff3333; padding:1rem; border-radius:4px; margin-bottom:1rem;"><?= htmlspecialchars($post_error) ?></div>
            <?php endif; ?>
            <?php if ($post_success): ?>
                <div class="alert alert-success" style="background:rgba(0,255,0,0.1); border:1px solid #00ff00; color:#00ff00; padding:1rem; border-radius:4px; margin-bottom:1rem;"><?= htmlspecialchars($post_success) ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="post_feed" value="1">
                <textarea id="postContent" name="content" class="form-control" rows="3" placeholder="What's happening in Somnia?" required style="width:100%; padding:1rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px; margin-bottom:1rem; resize:vertical;"></textarea>

                <div style="margin-bottom: 1rem;">
                    <input type="file" name="media" id="mediaInput" accept="image/*,video/*" style="color: var(--color-text); font-size: 0.9rem;">
                    <div id="mediaPreviewContainer" style="display:none; margin-top:1rem; padding:0.5rem; border:2px solid var(--color-primary); border-radius:8px; background:rgba(0,0,0,0.3); max-width: 100%;">
                        <img id="mediaPreview" src="#" alt="Preview" style="max-width:100%; max-height:300px; display:block; border-radius:4px;">
                    </div>
                </div>

                <div style="text-align:right;">
                    <button type="submit" id="btnPost" class="btn btn-primary" disabled>Post</button>
                </div>
            </form>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const postContent = document.getElementById('postContent');
                const btnPost = document.getElementById('btnPost');
                const mediaInput = document.getElementById('mediaInput');
                const mediaPreviewContainer = document.getElementById('mediaPreviewContainer');
                const mediaPreview = document.getElementById('mediaPreview');

                // Initial state check
                btnPost.disabled = !postContent.value.trim();

                postContent.addEventListener('input', function() {
                    btnPost.disabled = !this.value.trim();
                });

                mediaInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        if (file.type.startsWith('image/')) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                mediaPreview.src = e.target.result;
                                mediaPreviewContainer.style.display = 'inline-block';
                            }
                            reader.readAsDataURL(file);
                        } else {
                            mediaPreviewContainer.style.display = 'none'; // Don't preview videos for now, or just hide
                        }
                    } else {
                        mediaPreviewContainer.style.display = 'none';
                    }
                });
            });
            </script>
        </div>
    <?php else: ?>
        <div style="margin-bottom: 2rem; position:relative; z-index:1; text-align:center; padding: 2rem; background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border);">
            <p style="margin-bottom: 1rem; color:var(--color-text-muted);">Want to join the conversation?</p>
            <a href="login.php" class="btn btn-primary">Login to Post</a>
        </div>
    <?php endif; ?>

    <div class="eco-grid" style="margin-bottom: 4rem; position:relative; z-index:1;">
        <?php if (count($feeds) > 0): ?>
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
                        <div style="display:flex; gap:1rem; align-items:center;">
                            <a href="user.php?username=<?= urlencode($feed['author_handle']) ?>" style="text-decoration:none; display:flex; gap:1rem; align-items:center;">
                                <?php 
                                    $avatarClass = '';
                                    if (!empty($feed['roles'])) {
                                        $avatarClass = RoleStyles::getAvatarClass($feed['roles']);
                                    }
                                ?>
                                <div class="feed-avatar <?= $avatarClass ?>" style="width: 48px; height: 48px; font-size:1.2rem; display:flex; align-items:center; justify-content:center; border-radius:50%; background:#333;">
                                    <?php if (!empty($feed['author_avatar'])): ?>
                                        <img src="<?= strpos($feed['author_avatar'], 'http') === 0 ? htmlspecialchars($feed['author_avatar']) : 'uploads/' . htmlspecialchars($feed['author_avatar']) ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                                    <?php else: ?>
                                        <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center;">
                                            <?= strtoupper(substr($feed['author_name'], 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="feed-author-name" style="font-weight:bold; font-size:1.1rem; color:#fff;">
                                        <?= htmlspecialchars($feed['author_name']) ?>
                                        <?php if (!empty($feed['roles'])) echo RoleStyles::getRoleBadge($feed['roles']); ?>
                                    </div>
                                    <div class="feed-author-handle" style="font-size:0.9rem; color:#666;">@<?= htmlspecialchars($feed['author_handle']) ?></div>
                                </div>
                            </a>
                        </div>
                        <div style="display:flex; gap:0.5rem; align-items:center;">
                            <span class="eco-card-cat" style="font-size: 0.7rem; color:var(--color-primary); border: 1px solid rgba(0, 255, 204, 0.2); padding: 0.2rem 0.5rem; border-radius: 4px; text-transform: uppercase;"><?= htmlspecialchars($feed['type']) ?></span>
                            <?php if($is_link): ?>
                                <svg style="width:16px; height:16px; fill:var(--color-text-muted);" viewBox="0 0 24 24"><path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/></svg>
                            <?php endif; ?>
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $feed['user_id']): ?>
                                <button onclick="deletePost(<?= $feed['id'] ?>)" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; display:flex; align-items:center; padding:0 0.2rem;" title="Delete Post">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" onmouseover="this.style.stroke='#ff3333'" onmouseout="this.style.stroke='currentColor'"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Content -->
                    <div style="padding: 1.5rem; color:#ddd; line-height:1.6; flex: 1; overflow: hidden; display: flex; flex-direction: column;">
                        <div id="post-text-<?= $feed['id'] ?>" data-original="<?= htmlspecialchars($feed['content']) ?>">
                            <?php
                                $raw_text = htmlspecialchars($feed['content']);
                                $is_truncated = false;
                                if (mb_strlen($raw_text) > 250) {
                                    $raw_text = mb_substr($raw_text, 0, 250) . '...';
                                    $is_truncated = true;
                                }
                                // Parse mentions (@username)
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
                                <video src="uploads/<?= htmlspecialchars($feed['image']) ?>" controls style="width:100%; height:180px; object-fit:cover; border-radius:4px; border:1px solid #222;"></video>
                            <?php else: ?>
                                <img src="uploads/<?= htmlspecialchars($feed['image']) ?>" style="width:100%; height:180px; object-fit:cover; border-radius:4px; border:1px solid #222;">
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
                                data-author-name="<?= htmlspecialchars($feed['author_name']) ?>"
                                data-author-handle="<?= htmlspecialchars($feed['author_name']) ?>"
                                data-author-avatar="<?= htmlspecialchars($feed['author_avatar']) ?>"
                                data-time="<?= date('M d', strtotime($feed['created_at'])) ?>"
                                data-content="<?= htmlspecialchars(strip_tags($feed['content'])) ?>"
                                style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;">
                                💬 <span id="comment-count-<?= $feed['id'] ?>"><?= $comment_count ?></span>
                            </button>

                            <!-- Share -->
                            <button onclick="sharePost(<?= $feed['id'] ?>)" style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;" title="Share / Copy Link">
                                🔗 Share
                            </button>

                            <!-- Internal Chat Share -->
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <button onclick="shareViaChat(<?= $feed['id'] ?>)" style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;" title="Forward via Chat">
                                    ✉️ Forward
                                </button>
                            <?php endif; ?>

                            <!-- Report -->
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <button onclick="openReportModal('post', <?= $feed['id'] ?>)" style="background:transparent; padding:0; border:none; color:var(--color-text-muted); font-size:0.95rem; display:flex; gap:0.4rem; align-items:center; cursor:pointer; white-space:nowrap; font-family:inherit;" title="Report this post">
                                    🚩 Report
                                </button>
                            <?php endif; ?>

                            <?php if($is_link): ?>
                                <a href="<?= htmlspecialchars($feed['post_url']) ?>" target="_blank" style="color:var(--color-primary); text-decoration:none; display:flex; gap:0.4rem; align-items:center; font-size:0.95rem; white-space:nowrap;">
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
        <?php else: ?>
            <div style="text-align: center; color: var(--color-text-muted); padding: 3rem; border: 1px dashed var(--color-border); border-radius: 8px;">No posts yet.</div>
        <?php endif; ?>
    </div>

</div>

<script>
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
    let url = window.location.origin + window.location.pathname.replace('community.php', '') + 'community_post.php?id=' + id;
    navigator.clipboard.writeText(url).then(() => {
        alert("Link copied to clipboard! You can now paste it anywhere.");
    }).catch(err => {
        alert("Failed to copy link.");
    });
}


function shareViaChat(id) {
    // Redirect to compose message with a post link attached
    window.location.href = 'chat_compose.php?share_post=' + id;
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
            // Remove the post from the DOM instantly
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

<!-- Custom Prompt Modal -->
<div id="somnia-prompt-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:99999; align-items:center; justify-content:center;">
    <div style="background:#1a1a1a; padding:2rem; border-radius:12px; width:90%; max-width:400px; border:1px solid #333;">
        <h3 style="margin-top:0; margin-bottom:1rem; font-size:1.2rem;">Invest in Prediction</h3>
        <p id="somnia-prompt-text" style="color:#aaa; margin-bottom:1.5rem; font-size:0.95rem;"></p>
        <input type="number" id="somnia-prompt-input" class="form-control" placeholder="Enter USDC amount" style="width:100%; box-sizing:border-box; margin-bottom:1.5rem;">
        <div style="display:flex; gap:1rem; justify-content:flex-end;">
            <button id="somnia-prompt-cancel" class="btn" style="background:#333; color:#fff;">Cancel</button>
            <button id="somnia-prompt-confirm" class="btn btn-primary">Confirm Bet</button>
        </div>
    </div>
</div>

<script>
// Custom Prompt Promise
function customPrompt(message) {
    return new Promise((resolve) => {
        const modal = document.getElementById('somnia-prompt-modal');
        const text = document.getElementById('somnia-prompt-text');
        const input = document.getElementById('somnia-prompt-input');
        const cancel = document.getElementById('somnia-prompt-cancel');
        const confirm = document.getElementById('somnia-prompt-confirm');

        text.textContent = message;
        input.value = '';
        modal.style.display = 'flex';
        input.focus();

        const close = (val) => {
            modal.style.display = 'none';
            cancel.onclick = null;
            confirm.onclick = null;
            resolve(val);
        };

        cancel.onclick = () => close(null);
        confirm.onclick = () => close(input.value);
    });
}

function customAlert(message) {
    return new Promise((resolve) => {
        const modal = document.getElementById('somnia-prompt-modal');
        const text = document.getElementById('somnia-prompt-text');
        const input = document.getElementById('somnia-prompt-input');
        const cancel = document.getElementById('somnia-prompt-cancel');
        const confirm = document.getElementById('somnia-prompt-confirm');

        text.textContent = message;
        input.style.display = 'none';
        cancel.style.display = 'none';
        confirm.textContent = 'OK';
        modal.style.display = 'flex';

        const close = () => {
            modal.style.display = 'none';
            input.style.display = 'block';
            cancel.style.display = 'block';
            confirm.textContent = 'Confirm Bet';
            confirm.onclick = null;
            resolve();
        };

        confirm.onclick = close;
    });
}

async function tradeMarket(market_id, outcome, price) {
    if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
    let amount = await customPrompt(`You are betting on ${outcome} at ~$${price.toFixed(4)}. How much USDC do you want to invest?`);
    if (!amount || isNaN(amount) || amount <= 0) return;
    
    try {
        let res = await fetch('api/trade_market.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ market_id, outcome, amount })
        });
        let data = await res.json();
        
        if (data.success) {
            await customAlert(`Success! You bought ${data.shares_bought} shares of ${outcome} at an average price of $${data.avg_price}. Spent: $${data.spent}. Refunded: $${data.refunded}`);
            window.location.reload();
        } else {
            await customAlert('Error: ' + data.error);
        }
    } catch (e) {
        await customAlert('An error occurred');
    }
}

const platformAddressAgent = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
const agentIdAgent = "12847293847561029384"; // LLM Inference

const platformAbiAgent = [
    "function createRequest(uint256 agentId, address callbackAddress, bytes4 callbackSelector, bytes calldata payload) payable returns (uint256)",
    "function getRequestDeposit() view returns (uint256)",
    "event RequestFinalized(uint256 indexed requestId, uint8 status)",
    "event RequestCreated(uint256 indexed requestId, uint256 indexed agentId, uint256 perAgentBudget, bytes payload, address[] subcommittee)",
    "function submitResponse(uint256 requestId, bytes result, uint256 receipt, bool success, uint256 executionCost)"
];

const agentAbiAgent = [
    "function inferChat(string[] roles, string[] messages, bool chainOfThought) returns (string)"
];

async function askPredictorAgent(btn, market_id, question) {
    if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
    if (typeof ethers === 'undefined' || !window.ethereum) {
        await customAlert("Please install MetaMask to use the Web3 Agent feature.");
        return;
    }

    let box = btn.nextElementSibling;
    
    if (box.style.display === 'block') {
        box.style.display = 'none';
        return;
    }

    let origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting prompt...';
    btn.disabled = true;

    try {
        // Switch to Somnia Testnet
        try {
            await window.ethereum.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: '0xc488' }] });
        } catch (switchError) {
            if (switchError.code === 4902) {
                await window.ethereum.request({
                    method: 'wallet_addEthereumChain',
                    params: [{
                        chainId: '0xc488',
                        chainName: 'Somnia Testnet',
                        nativeCurrency: { name: 'STT', symbol: 'STT', decimals: 18 },
                        rpcUrls: ['https://dream-rpc.somnia.network'],
                        blockExplorerUrls: ['https://testnet.explorer.somnia.network']
                    }]
                });
            } else {
                throw switchError;
            }
        }

        // 1. Get Prompts injected with real-time data
        let res = await fetch('api/predict_market.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question, get_prompt: true })
        });
        let data = await res.json();
        
        if (!data.success) {
            if(data.error === 'Unauthorized') window.location.href='login.php';
            throw new Error(data.error);
        }

        const systemPrompt = data.system;
        const userPrompt = data.user;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Waiting for Signature...';

        // 2. Setup Ethers
        if (typeof ensureSomniaNetwork === 'function') { await ensureSomniaNetwork(window.ethereum); }
        const provider = new ethers.providers.Web3Provider(window.ethereum);
        const signer = provider.getSigner();
        const platformContract = new ethers.Contract(platformAddressAgent, platformAbiAgent, signer);
        const agentIface = new ethers.utils.Interface(agentAbiAgent);

        // 3. Encode payload
        const payload = agentIface.encodeFunctionData("inferChat", [
            ["system", "user"],
            [systemPrompt, userPrompt],
            false
        ]);

        // 4. Calculate deposit
        const reserve = await platformContract.getRequestDeposit();
        const reward = ethers.utils.parseEther("0.21"); 
        const deposit = reserve.add(reward);

        const userAddress = await signer.getAddress();
        const userBalance = await provider.getBalance(userAddress);
        const requiredBalance = deposit.add(ethers.utils.parseEther("0.005"));

        if (userBalance.lt(requiredBalance)) {
            throw new Error(`Insufficient STT Balance! You need at least ${parseFloat(ethers.utils.formatEther(requiredBalance)).toFixed(3)} STT (Deposit + Gas) to run this Agent Analysis.`);
        }

        // 5. Send transaction
        const tx = await platformContract.createRequest(
            agentIdAgent,
            "0x0000000000000000000000000000000000000000",
            "0x00000000",
            payload,
            { value: deposit }
        );

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Confirming Tx...';
        const receipt = await tx.wait();

        let reqId;
        for (const log of receipt.logs) {
            try {
                const parsed = platformContract.interface.parseLog(log);
                if (parsed.name === 'RequestCreated') {
                    reqId = parsed.args.requestId;
                    break;
                }
            } catch(e) {}
        }
        if (!reqId) throw new Error("Request ID not found in logs.");

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agent Thinking (~45s)...';

        // 7. Wait for RequestFinalized
        let foundLog = null;
        const filter = platformContract.filters.RequestFinalized(reqId);
        
        for (let i = 0; i < 40; i++) { 
            await new Promise(r => setTimeout(r, 2000));
            const logs = await provider.getLogs({
                ...filter,
                fromBlock: receipt.blockNumber,
                toBlock: 'latest'
            });
            if (logs.length > 0) {
                foundLog = logs[0];
                break;
            }
        }

        if (!foundLog) throw new Error("On-chain request timed out.");
        const parsedFinalized = platformContract.interface.parseLog(foundLog);
        if (parsedFinalized.args.status !== 2) throw new Error("Agent execution failed on-chain.");

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Decoding Result...';
        const finalTx = await provider.getTransaction(foundLog.transactionHash);
        const decodedInput = platformContract.interface.decodeFunctionData("submitResponse", finalTx.data);
        const decodedString = agentIface.decodeFunctionResult("inferChat", decodedInput.result)[0];

        box.innerText = decodedString.replace(/```json/gi, '').replace(/```/g, '').trim();
        box.style.display = 'block';

    } catch (err) {
        console.error("Agent Request Error:", err);
        let msg = err.message || 'An error occurred while contacting the Somnia Agent.';
        
        if (msg.includes('UNPREDICTABLE_GAS_LIMIT') || msg.includes('execution reverted')) {
            msg = "Transaction failed. This usually means you don't have enough STT for gas, or the Agent network is currently busy.";
        } else if (msg.includes('user rejected')) {
            msg = "Transaction was canceled.";
        }

        await customAlert(msg);
    } finally {
        btn.innerHTML = origHtml;
        btn.disabled = false;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>



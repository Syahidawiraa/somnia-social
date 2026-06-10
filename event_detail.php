<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['id'])) {
    header("Location: events.php");
    exit;
}

$id = $_GET['id'];

// Fetch Event
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();

if (!$event) {
    header("Location: events.php");
    exit;
}

// Fetch Winners
$stmt = $pdo->prepare("SELECT * FROM event_winners WHERE event_id = ? ORDER BY created_at ASC");
$stmt->execute([$id]);
$winners = $stmt->fetchAll();


// Fetch comments
$stmt = $pdo->prepare("SELECT c.*, u.username, u.avatar FROM comments c JOIN users u ON c.user_id = u.id WHERE c.entity_type = 'event' AND c.entity_id = ? ORDER BY c.created_at ASC");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem; position:relative;">
    <div class="eco-hero-bg"></div>

    <a href="events.php" class="btn btn-outline" style="margin-bottom: 2rem;">&lt;&lt; Back to Events</a>

    <div class="card" style="background: rgba(10, 10, 15, 0.8); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; overflow: hidden; margin-bottom: 4rem;">
        <?php if ($event['image']): ?>
            <img src="uploads/<?= htmlspecialchars($event['image']) ?>" class="somnia-lightbox" style="width: 100%; height: 300px; object-fit: cover; filter: grayscale(100%); opacity: 0.5; cursor:zoom-in;">
        <?php else: ?>
            <div style="width: 100%; height: 200px; background: #111; display:flex; align-items:center; justify-content:center; color:#333; font-size:3rem; font-weight:bold;">EVENT</div>
        <?php endif; ?>

        <div style="padding: 3rem;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1rem;">
                <h1 style="font-size: 2.5rem; margin:0; line-height:1.2;"><?= htmlspecialchars($event['title']) ?></h1>
                <?php
                    $now = time();
                    $start_time = strtotime($event['start_date']);
                    $end_time = $event['end_date'] ? strtotime($event['end_date']) : null;
                    
                    if ($end_time && $now > $end_time) {
                        echo '<span class="eco-status-badge ended" style="background: rgba(255, 51, 51, 0.2); color: #ff3333; border: 1px solid #ff3333; font-size:1rem; padding: 0.5rem 1rem;">ENDED</span>';
                    } else {
                        echo '<span class="eco-status-badge live" style="background: rgba(0, 255, 204, 0.2); color: #00ffcc; border: 1px solid #00ffcc; font-size:1rem; padding: 0.5rem 1rem;">LIVE</span>';
                    }
                ?>
            </div>
            
            <div style="margin-bottom: 2rem;">
                <span class="eco-card-cat" style="color:var(--color-primary); border-color:rgba(0,255,204,0.3); font-size:1rem; padding: 0.3rem 0.8rem;"><?= htmlspecialchars($event['type']) ?></span>
                <span style="color:#888; margin-left: 1rem; font-size:0.9rem;">
                    <?php if ($end_time && $now > $end_time): ?>
                        Ended on <?= date('M d, Y', $end_time) ?>
                    <?php else: ?>
                        Starts on <?= date('M d, Y', $start_time) ?>
                    <?php endif; ?>
                </span>
            </div>

            <p style="font-size: 1.1rem; line-height:1.8; color: #ccc; margin-bottom: 2rem;">
                <?= nl2br(htmlspecialchars($event['description'])) ?>
            </p>

            <div style="display: flex; align-items: center; justify-content: space-between; background: rgba(255,255,255,0.05); padding: 1.5rem; border-radius: 8px; border: 1px solid #333;">
                <div>
                    <h3 style="margin:0 0 0.5rem 0; color:var(--color-primary);">Event Reward</h3>
                    <p style="margin:0; font-size:1.1rem; font-weight:bold;"><?= htmlspecialchars($event['reward'] ? $event['reward'] : 'TBA') ?></p>
                </div>
                <a href="<?= htmlspecialchars($event['url']) ?>" target="_blank" class="btn btn-primary" style="padding: 0.8rem 2rem; font-size: 1.1rem;">
                    <?= ($end_time && $now > $end_time) ? 'View Event' : 'Join Event' ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Winners Section -->
    <div style="text-align: center; margin-bottom: 3rem;">
        <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">Event Winners</h2>
        <p style="color: #aaa; font-size: 1.1rem;">Congratulations to all the participants who won!</p>
    </div>

    <?php if (count($winners) > 0): ?>
        <div class="eco-grid">
            <?php foreach ($winners as $index => $w): ?>
                <div class="eco-card" style="text-align: center; padding: 2rem; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative;">
                    <!-- Trophy icon for top 3 -->
                    <?php if ($index == 0): ?>
                        <div style="position: absolute; top: 1rem; right: 1rem; font-size: 2rem;">🥇</div>
                    <?php elseif ($index == 1): ?>
                        <div style="position: absolute; top: 1rem; right: 1rem; font-size: 2rem;">🥈</div>
                    <?php elseif ($index == 2): ?>
                        <div style="position: absolute; top: 1rem; right: 1rem; font-size: 2rem;">🥉</div>
                    <?php endif; ?>

                    <?php if ($w['x_link']): ?>
                        <a href="<?= htmlspecialchars($w['x_link']) ?>" target="_blank" style="text-decoration:none; color:inherit; display:flex; flex-direction:column; align-items:center;">
                    <?php endif; ?>

                    <div style="width: 100px; height: 100px; border-radius: 50%; overflow: hidden; margin-bottom: 1.5rem; border: 3px solid <?= $index==0 ? '#ffd700' : ($index==1 ? '#c0c0c0' : ($index==2 ? '#cd7f32' : '#444')) ?>; transition: transform 0.2s;">
                        <?php if ($w['profile_image']): ?>
                            <img src="uploads/<?= htmlspecialchars($w['profile_image']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; background: #222; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: bold; color: #fff;">
                                <?= strtoupper(substr($w['name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h3 style="margin: 0 0 0.5rem 0; font-size: 1.3rem;">
                        <?= htmlspecialchars($w['name']) ?>
                        <?php if ($w['x_link']): ?>
                            <span style="color:#1DA1F2; margin-left:0.3rem;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="vertical-align: middle;"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </span>
                        <?php endif; ?>
                    </h3>

                    <?php if ($w['x_link']): ?>
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($w['wallet']): ?>
                        <div style="background: #111; padding: 0.3rem 0.8rem; border-radius: 20px; font-family: monospace; color: #888; font-size: 0.85rem; margin-bottom: 1rem;">
                            <?= htmlspecialchars($w['wallet']) ?>
                        </div>
                    <?php endif; ?>

                    <div style="color: var(--color-primary); font-weight: bold; font-size: 1.1rem; margin-top: auto;">
                        Prize: <?= htmlspecialchars($w['prize']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 4rem; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px dashed #333;">
            <h3 style="color: #666;">Winners haven't been announced yet.</h3>
            <p style="color: #444;">Stay tuned for updates from the team!</p>
        </div>
    <?php endif; ?>

    <!-- Comments Section -->
    <div id="comments" style="margin-top: 4rem; padding-top: 2rem; border-top: 1px solid var(--color-border);">
        <h2 style="margin-bottom: 2rem;">Comments (<?= count($comments) ?>)</h2>

        <?php if (isset($_SESSION['user_id'])): ?>
            <div style="background:var(--color-surface); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border); margin-bottom: 2rem;">
                <form class="ajax-comment-form">
                    <input type="hidden" name="entity_type" value="event">
                    <input type="hidden" name="entity_id" value="<?= $id ?>">
                    <textarea name="content" class="form-control" rows="3" placeholder="Leave a reply... You can use @username to mention someone." required style="width:100%; padding:1rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px; margin-bottom:1rem; resize:vertical;"></textarea>
                    <div style="text-align:right;">
                        <button type="submit" class="btn btn-primary">Post Comment</button>
                    </div>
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
                if (count($comments) > 0) {
                    $comment_tree = [];
                    foreach ($comments as $c) {
                        $pid = $c['parent_id'] ?? 0;
                        if (!isset($comment_tree[$pid])) $comment_tree[$pid] = [];
                        $comment_tree[$pid][] = $c;
                    }
                    require_once 'includes/comments_template.php';
                    render_comments($comment_tree, 0, 0);
                } else {
                    echo '<p style="color:var(--color-text-muted); font-style:italic;">No comments yet. Be the first to share your thoughts!</p>';
                }
                ?>
            </div>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>

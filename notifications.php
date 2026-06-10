<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Fetch total count for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_notifications = $stmt->fetchColumn();
$total_pages = ceil($total_notifications / $limit);

// Fetch notifications
$stmt = $pdo->prepare("
    SELECT n.*, u.username as actor_name, u.avatar as actor_avatar 
    FROM notifications n 
    LEFT JOIN users u ON n.actor_id = u.id 
    WHERE n.user_id = ? 
    ORDER BY n.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $user_id, PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 800px; margin: 6rem auto 4rem auto; position:relative; z-index:1;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
        <h1 style="color:var(--color-primary); margin: 0;">Notifications</h1>
        <button id="btn-read-all" onclick="markAllAsRead()" class="btn btn-outline" style="font-size:0.9rem;">Mark All as Read</button>
    </div>
    
    <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; overflow:hidden;">
        <?php if (count($notifications) > 0): ?>
            <?php foreach ($notifications as $notif): ?>
                <?php
                    $link = "#";
                    if ($notif['entity_type'] == 'news') $link = "article.php?id=" . $notif['entity_id'];
                    if ($notif['entity_type'] == 'event') $link = "event_detail.php?id=" . $notif['entity_id'];
                    if ($notif['entity_type'] == 'community') $link = "community_post.php?id=" . $notif['entity_id'];
                    if ($notif['entity_type'] == 'user') $link = "user.php?username=" . urlencode((string)($notif['actor_name'] ?? 'Unknown'));
                    
                    if (!empty($notif['comment_id']) && $notif['entity_type'] != 'user') {
                        $link .= "#comment-" . $notif['comment_id'];
                    }
                    
                    $bg = $notif['is_read'] ? 'transparent' : 'rgba(0, 255, 204, 0.05)';
                    $isUnread = !$notif['is_read'];
                ?>
                <a href="<?= htmlspecialchars($link) ?>" onclick="markAsRead(<?= $notif['id'] ?>, this, event)" class="notif-item <?= $isUnread ? 'unread' : '' ?>" style="display:block; padding: 1.5rem; border-bottom: 1px solid var(--color-border); text-decoration: none; color: inherit; background: <?= $bg ?>; transition: background 0.2s;" onmouseover="if(!this.classList.contains('unread')) this.style.background='rgba(255,255,255,0.02)'" onmouseout="if(!this.classList.contains('unread')) this.style.background='transparent'">
                    <div style="display:flex; gap: 1rem; align-items:center;">
                        <div style="width:40px; height:40px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                            <?php if (!empty($notif['actor_avatar'])): ?>
                                <img src="uploads/<?= htmlspecialchars($notif['actor_avatar']) ?>" style="width:100%; height:100%; object-fit:cover;">
                            <?php else: ?>
                                <?= htmlspecialchars(strtoupper(substr($notif['actor_name'] ?? 'S', 0, 1))) ?>
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1;">
                            <div style="color:var(--color-text);">
                                <strong style="color:var(--color-primary);"><?= htmlspecialchars($notif['actor_name'] ?? 'System') ?></strong>
                                <?= htmlspecialchars($notif['message']) ?>
                            </div>
                            <div style="font-size:0.8rem; color:var(--color-text-muted); margin-top:0.25rem;">
                                <?= date('M d, Y H:i', strtotime($notif['created_at'])) ?>
                            </div>
                        </div>
                        <?php if ($isUnread): ?>
                            <div class="unread-dot" style="width:10px; height:10px; background:var(--color-primary); border-radius:50%; box-shadow: 0 0 8px var(--color-primary);"></div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="padding: 3rem; text-align:center; color:var(--color-text-muted);">
                You don't have any notifications yet.
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div style="display:flex; justify-content:center; gap:0.5rem; margin-top: 2rem;">
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        if ($start_page > 1) {
            ?><a href="notifications.php?page=1" class="btn btn-outline" style="padding: 0.5rem 1rem; text-decoration: none; border-radius:4px; font-weight:bold;">1</a><?php
            if ($start_page > 2) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
        }
        for($i=$start_page; $i<=$end_page; $i++): 
        ?>
            <a href="notifications.php?page=<?= $i ?>" class="btn <?= ($i == $page) ? 'btn-primary' : 'btn-outline' ?>" style="padding: 0.5rem 1rem; text-decoration: none; border-radius:4px; font-weight:bold;">
                <?= $i ?>
            </a>
        <?php 
        endfor; 
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
            ?><a href="notifications.php?page=<?= $total_pages ?>" class="btn btn-outline" style="padding: 0.5rem 1rem; text-decoration: none; border-radius:4px; font-weight:bold;"><?= $total_pages ?></a><?php
        }
        ?>
    </div>
    <?php endif; ?>
</div>

<script>
async function markAsRead(id, el, event) {
    if (!el.classList.contains('unread')) return; // already read
    
    // Don't prevent default, allow navigation
    
    // Call API in background
    fetch('api/read_notification.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ notif_id: id })
    });
    
    // Instantly update UI
    el.classList.remove('unread');
    el.style.background = 'transparent';
    let dot = el.querySelector('.unread-dot');
    if (dot) dot.remove();
    
    // Decrement badge
    let badge = document.getElementById('notif-badge');
    if (badge) {
        let count = parseInt(badge.textContent) - 1;
        if (count <= 0) {
            badge.style.display = 'none';
        } else {
            badge.textContent = count;
        }
    }
}

async function markAllAsRead() {
    try {
        let res = await fetch('api/read_all_notifications.php', { method: 'POST' });
        let data = await res.json();
        if (data.success) {
            // Update UI
            document.querySelectorAll('.notif-item.unread').forEach(el => {
                el.classList.remove('unread');
                el.style.background = 'transparent';
                let dot = el.querySelector('.unread-dot');
                if (dot) dot.remove();
            });
            // Hide badge
            let badge = document.getElementById('notif-badge');
            if (badge) badge.style.display = 'none';
        }
    } catch (e) {
        console.error('Error marking all as read');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>

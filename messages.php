<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'read_all') {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ?")->execute([$user_id]);
    
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    
    header("Location: messages.php");
    exit;
}

// Fetch distinct conversations
// We want to list all users who we have sent a message to OR received a message from
// We also ALWAYS include SomniaAgent
$stmt = $pdo->prepare("
    SELECT 
        u.id, 
        u.username, 
        u.avatar,
        COALESCE(MAX(m.created_at), '2000-01-01 00:00:00') as last_msg_time,
        (SELECT content FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_msg,
        (SELECT SUM(is_read = 0) FROM messages WHERE sender_id = u.id AND receiver_id = ?) as unread_count
    FROM users u
    LEFT JOIN messages m ON (m.sender_id = u.id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.id)
    WHERE u.id != ? AND (m.id IS NOT NULL OR u.username = 'SomniaAgent')
    GROUP BY u.id
    ORDER BY last_msg_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$conversations = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 1200px; margin: 6rem auto 4rem auto; position:relative; z-index:1;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
        <h1 style="color:var(--color-primary); margin:0;">Inbox</h1>
        <div style="display:flex; gap:1rem; align-items:center;">
            <form method="POST" style="margin:0;" id="readAllForm">
                <input type="hidden" name="action" value="read_all">
                <?php 
                    $has_unread = (isset($unread_msgs) && $unread_msgs > 0);
                ?>
                <button type="submit" <?= !$has_unread ? 'disabled' : '' ?> style="background:transparent; border:1px solid var(--color-border); color:var(--color-text); padding:0.5rem 1rem; border-radius:8px; font-family:var(--font-main); transition:background 0.2s; opacity: <?= $has_unread ? '1' : '0.4' ?>; cursor: <?= $has_unread ? 'pointer' : 'not-allowed' ?>;" <?= $has_unread ? 'onmouseover="this.style.background=\'rgba(255,255,255,0.1)\'" onmouseout="this.style.background=\'transparent\'"' : '' ?>>✔️ Read All</button>
            </form>
            <a href="chat_compose.php" class="btn btn-primary">✉️ New Message</a>
        </div>
    </div>
    
    <div id="inbox-list" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; overflow:hidden;">
        <?php if (count($conversations) > 0): ?>
            <?php foreach ($conversations as $conv): ?>
                <a href="chat.php?user=<?= $conv['id'] ?>" onclick="this.querySelector('.msg-new-badge')?.remove();" style="display:block; padding: 1.5rem; border-bottom: 1px solid var(--color-border); text-decoration: none; color: inherit; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,255,204,0.05)'" onmouseout="this.style.background='transparent'">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <div style="display:flex; gap: 1rem; align-items:center;">
                            <div style="width:50px; height:50px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                                <?php if (!empty($conv['avatar'])): ?>
                                    <img src="uploads/<?= htmlspecialchars($conv['avatar']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                <?php else: ?>
                                    <?= htmlspecialchars(strtoupper(substr($conv['username'], 0, 1))) ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h3 style="margin:0 0 0.25rem 0; color:var(--color-text); display:flex; align-items:center; gap:0.5rem;">
                                    <?= htmlspecialchars($conv['username']) ?>
                                    <?php if ($conv['unread_count'] > 0): ?>
                                        <span class="msg-new-badge" style="background:red; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; font-weight:bold;"><?= $conv['unread_count'] ?> NEW</span>
                                    <?php endif; ?>
                                </h3>
                                <div style="font-size:0.9rem; color:var(--color-text-muted); max-width:400px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <?= htmlspecialchars($conv['last_msg'] ?: 'Attached a link') ?>
                                </div>
                            </div>
                        </div>
                        <div style="font-size:0.8rem; color:var(--color-text-muted);">
                            <?= date('M d, Y H:i', strtotime($conv['last_msg_time'])) ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="padding: 4rem; text-align:center; color:var(--color-text-muted);">
                <div style="font-size:3rem; margin-bottom:1rem;">📭</div>
                <p>Your inbox is empty.</p>
                <a href="chat_compose.php" class="btn btn-outline" style="margin-top:1rem;">Start a conversation</a>
            </div>
        <?php endif; ?>
    </div>
</div>



<script>
document.getElementById('readAllForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button');
    btn.disabled = true;
    const originalText = btn.innerHTML;
    btn.innerHTML = 'Wait...';
    
    const formData = new FormData(this);
    try {
        const res = await fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            btn.innerHTML = '✔️ Read All';
            btn.style.opacity = '0.4';
            btn.style.cursor = 'not-allowed';
            btn.onmouseover = null;
            btn.onmouseout = null;
            
            // Remove badges on the screen!
            document.querySelectorAll('.msg-new-badge').forEach(b => b.remove());
            
            // Remove navbar badge manually to satisfy "realtime" immediately!
            const navMsgBadge = document.querySelector('#nav-msgs span');
            if (navMsgBadge) navMsgBadge.remove();
            
            // If there's no other notifications, we can remove the tiny dot on the user avatar too
            const notifBadge = document.querySelector('#nav-notif span');
            if (!notifBadge) {
                const totalNotif = document.getElementById('total-notif-badge');
                if (totalNotif) totalNotif.remove();
            }
        }
    } catch(err) {
        console.error(err);
        window.location.reload();
    }
});

// Also manually remove the navbar badge instantly when clicking a specific chat link
document.querySelectorAll('a[href^="chat.php?user="]').forEach(link => {
    link.addEventListener('click', function() {
        const badge = this.querySelector('.msg-new-badge');
        if (badge) {
            badge.remove();
            
            // We blindly reduce or remove the nav badge immediately to feel "realtime"
            const navMsgBadge = document.querySelector('#nav-msgs span');
            if (navMsgBadge) {
                let currentCount = parseInt(navMsgBadge.innerText) || 0;
                if (currentCount <= 1) {
                    navMsgBadge.remove();
                    const notifBadge = document.querySelector('#nav-notif span');
                    if (!notifBadge) {
                        const totalNotif = document.getElementById('total-notif-badge');
                        if (totalNotif) totalNotif.remove();
                    }
                } else {
                    navMsgBadge.innerText = currentCount - 1;
                }
            }
        }
    });
});

// Poll for new inbox HTML
setInterval(async () => {
    try {
        const res = await fetch('api/fetch_inbox_html.php');
        const html = await res.text();
        const inboxList = document.getElementById('inbox-list');
        if (inboxList && html.trim() !== '') {
            inboxList.innerHTML = html;
            
            // Check if there are unread messages and enable the Read All button
            const readAllBtn = document.querySelector('#readAllForm button');
            if (readAllBtn) {
                if (html.includes('msg-new-badge')) {
                    readAllBtn.disabled = false;
                    readAllBtn.style.opacity = '1';
                    readAllBtn.style.cursor = 'pointer';
                    readAllBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.1)'; };
                    readAllBtn.onmouseout = function() { this.style.background = 'transparent'; };
                } else {
                    readAllBtn.disabled = true;
                    readAllBtn.style.opacity = '0.4';
                    readAllBtn.style.cursor = 'not-allowed';
                    readAllBtn.onmouseover = null;
                    readAllBtn.onmouseout = null;
                }
            }
        }
    } catch(err) { }
}, 5000);
</script>

<?php require_once 'includes/footer.php'; ?>

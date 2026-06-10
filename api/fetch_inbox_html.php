<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT 
        u.id, 
        u.username, 
        u.avatar,
        MAX(m.created_at) as last_msg_time,
        (SELECT content FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_msg,
        (SELECT SUM(is_read = 0) FROM messages WHERE sender_id = u.id AND receiver_id = ?) as unread_count
    FROM users u
    JOIN messages m ON (m.sender_id = u.id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.id)
    WHERE u.id != ?
    GROUP BY u.id
    ORDER BY last_msg_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$conversations = $stmt->fetchAll();

if (count($conversations) > 0): ?>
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

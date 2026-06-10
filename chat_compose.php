<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$share_post_id = $_GET['share_post'] ?? null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send'])) {
    $receiver_username = trim($_POST['receiver']);
    $content = trim($_POST['content']);
    $post_link_id = !empty($_POST['post_link_id']) ? (int)$_POST['post_link_id'] : null;
    
    // Find receiver
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$receiver_username]);
    $receiver_id = $stmt->fetchColumn();
    
    if (!$receiver_id) {
        $error = "User '$receiver_username' not found.";
    } elseif ($receiver_id == $user_id) {
        $error = "You cannot send a message to yourself.";
    } elseif (empty($content) && !$post_link_id) {
        $error = "Message cannot be empty.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content, post_link_id) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $receiver_id, $content, $post_link_id])) {
            header("Location: chat.php?user=" . $receiver_id);
            exit;
        } else {
            $error = "Failed to send message.";
        }
    }
}

// Fetch all users for dropdown
$stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE id != ? ORDER BY username ASC");
$stmt->execute([$user_id]);
$all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If sharing a post, fetch it for preview
$share_post = null;
if ($share_post_id) {
    $stmt = $pdo->prepare("SELECT * FROM community_feed WHERE id = ?");
    $stmt->execute([$share_post_id]);
    $share_post = $stmt->fetch();
}

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 600px; margin: 6rem auto 4rem auto; position:relative; z-index:1;">
    <h1 style="color:var(--color-primary); margin-bottom: 2rem;">New Message</h1>
    
    <div style="background:var(--color-surface); padding: 2rem; border-radius: 8px; border: 1px solid var(--color-border);">
        <?php if ($error): ?>
            <div class="alert alert-error" style="color:#ff3333; margin-bottom:1rem; border:1px solid #ff3333; padding:1rem; border-radius:4px; background:rgba(255,51,51,0.1);"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group" style="margin-bottom:1.5rem; position:relative;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text);">To (Username)</label>
                <input type="text" id="receiverInput" name="receiver" class="form-control" autocomplete="off" placeholder="Enter username..." required style="width:100%; padding:0.75rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px;">
                <div id="autocompleteResults" style="position:absolute; top:100%; left:0; right:0; background:var(--color-surface); border:1px solid var(--color-border); border-radius:4px; max-height:200px; overflow-y:auto; z-index:10; display:none; box-shadow:0 4px 12px rgba(0,0,0,0.5);"></div>
            </div>
            
            <?php if ($share_post): ?>
                <input type="hidden" name="post_link_id" value="<?= $share_post['id'] ?>">
                <div style="margin-bottom:1.5rem; padding:1rem; background:rgba(0,255,204,0.05); border:1px dashed var(--color-primary); border-radius:4px;">
                    <strong style="color:var(--color-primary); display:block; margin-bottom:0.5rem;">📎 Attached Post</strong>
                    <div style="color:var(--color-text-muted); font-size:0.9rem;">
                        <strong><?= htmlspecialchars($share_post['author_name']) ?>:</strong> 
                        <?= htmlspecialchars(substr($share_post['content'], 0, 100)) ?>...
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="form-group" style="margin-bottom:1.5rem;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text);">Message</label>
                <textarea name="content" class="form-control" rows="5" placeholder="Write your message here..." style="width:100%; padding:0.75rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px;"></textarea>
            </div>
            
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <a href="messages.php" style="color:var(--color-text-muted); text-decoration:none;">Cancel</a>
                <button type="submit" name="send" class="btn btn-primary">Send Message</button>
            </div>
        </form>
    </div>
</div>

<script>
const allUsers = <?= json_encode($all_users) ?>;
const input = document.getElementById('receiverInput');
const resultsBox = document.getElementById('autocompleteResults');

input.addEventListener('input', function() {
    const val = this.value.trim().toLowerCase();
    resultsBox.innerHTML = '';
    
    if (!val) {
        resultsBox.style.display = 'none';
        return;
    }
    
    // Filter users that start with the input (or contain the input)
    // We prioritize users starting with the input, then containing.
    const matches = allUsers.filter(u => u.username.toLowerCase().includes(val))
                            .sort((a, b) => {
                                let aStarts = a.username.toLowerCase().startsWith(val) ? 0 : 1;
                                let bStarts = b.username.toLowerCase().startsWith(val) ? 0 : 1;
                                return aStarts - bStarts;
                            });
    
    if (matches.length > 0) {
        matches.slice(0, 10).forEach(match => {
            const div = document.createElement('div');
            div.style.padding = '0.75rem 1rem';
            div.style.cursor = 'pointer';
            div.style.borderBottom = '1px solid var(--color-border)';
            div.style.color = 'var(--color-text)';
            div.style.display = 'flex';
            div.style.alignItems = 'center';
            div.style.gap = '0.75rem';
            
            // Create Avatar
            const avatarDiv = document.createElement('div');
            avatarDiv.style.width = '32px';
            avatarDiv.style.height = '32px';
            avatarDiv.style.borderRadius = '50%';
            avatarDiv.style.background = '#333';
            avatarDiv.style.display = 'flex';
            avatarDiv.style.alignItems = 'center';
            avatarDiv.style.justifyContent = 'center';
            avatarDiv.style.overflow = 'hidden';
            avatarDiv.style.flexShrink = '0';
            avatarDiv.style.fontSize = '0.9rem';
            
            if (match.avatar) {
                const img = document.createElement('img');
                img.src = 'uploads/' + match.avatar;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                avatarDiv.appendChild(img);
            } else {
                avatarDiv.textContent = match.username.charAt(0).toUpperCase();
            }
            
            // Create Username Text
            const textDiv = document.createElement('div');
            textDiv.textContent = match.username;
            textDiv.style.fontWeight = '500';
            
            div.appendChild(avatarDiv);
            div.appendChild(textDiv);
            
            div.addEventListener('mouseover', () => div.style.background = 'rgba(0,255,204,0.1)');
            div.addEventListener('mouseout', () => div.style.background = 'transparent');
            
            div.addEventListener('click', function() {
                input.value = match.username;
                resultsBox.style.display = 'none';
            });
            resultsBox.appendChild(div);
        });
        resultsBox.style.display = 'block';
    } else {
        resultsBox.style.display = 'none';
    }
});

// Close dropdown if clicked outside
document.addEventListener('click', function(e) {
    if (e.target !== input && e.target !== resultsBox) {
        resultsBox.style.display = 'none';
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>

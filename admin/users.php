<?php

require_once '../config/db.php';

// ── Handle all redirect-based actions BEFORE any output ────────────────────────

// Bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders)")->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}

// Delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    if ($uid !== (int)$_SESSION['admin_id']) {
        $s = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $s->execute([$uid]);
        $av = $s->fetchColumn();
        if ($av) @unlink('../uploads/' . $av);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
        header("Location: users.php?msg=" . urlencode('success:User deleted successfully.'));
    } else {
        header("Location: users.php?msg=" . urlencode('error:You cannot delete your own account.'));
    }
    exit;
}

// Ban user
if (isset($_GET['ban']) && is_numeric($_GET['ban'])) {
    $pdo->prepare("UPDATE users SET is_banned = 1 WHERE id = ?")->execute([(int)$_GET['ban']]);
    header("Location: users.php?msg=" . urlencode('success:User banned.'));
    exit;
}

// Unban user
if (isset($_GET['unban']) && is_numeric($_GET['unban'])) {
    $pdo->prepare("UPDATE users SET is_banned = 0 WHERE id = ?")->execute([(int)$_GET['unban']]);
    header("Location: users.php?msg=" . urlencode('success:User unbanned.'));
    exit;
}

// Promote to admin
if (isset($_GET['promote']) && is_numeric($_GET['promote'])) {
    $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([(int)$_GET['promote']]);
    header("Location: users.php?msg=" . urlencode('success:User promoted to admin.'));
    exit;
}

// Demote to user
if (isset($_GET['demote']) && is_numeric($_GET['demote'])) {
    $uid = (int)$_GET['demote'];
    if ($uid !== (int)$_SESSION['admin_id']) {
        $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([$uid]);
        header("Location: users.php?msg=" . urlencode('success:User demoted to regular user.'));
    } else {
        header("Location: users.php?msg=" . urlencode('error:You cannot demote yourself.'));
    }
    exit;
}

// ── All actions done — now safe to output HTML ─────────────────────────────────
require_once 'includes/header.php';

// ── Ensure is_banned column exists ─────────────────────────────────────────────
try {
    $pdo->query("SELECT is_banned FROM users LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE users ADD COLUMN is_banned TINYINT(1) DEFAULT 0");
}

// ── Ensure role column exists ──────────────────────────────────────────────────
try {
    $pdo->query("SELECT role FROM users LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'user'");
}

// ── Pagination & Search ────────────────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');
$limit = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$where = $search ? "WHERE username LIKE :s OR email LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$total = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$total->execute($params);
$total_rows = $total->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$stmt = $pdo->prepare("
    SELECT u.*,
        (SELECT COUNT(*) FROM community_feed WHERE user_id = u.id) AS post_count,
        (SELECT COUNT(*) FROM comments WHERE user_id = u.id) AS comment_count
    FROM users u
    $where
    ORDER BY u.username ASC
    LIMIT :lim OFFSET :off
");
if ($search) $stmt->bindValue(':s', '%' . $search . '%');
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

// Parse message
$msg_parts = isset($_GET['msg']) ? explode(':', $_GET['msg'], 2) : [];
?>

<div class="admin-header">
    <h2><i data-lucide="users"></i> User Management</h2>
    <span style="color:rgba(255,255,255,0.4); font-size:0.9rem;"><?= number_format($total_rows) ?> total users</span>
</div>

<?php if (count($msg_parts) === 2): ?>
    <div class="alert alert-<?= $msg_parts[0] === 'success' ? 'success' : 'error' ?>">
        <?= htmlspecialchars($msg_parts[1]) ?>
    </div>
<?php endif; ?>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search by username or email...">
</form>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'bulk_deleted'): ?>
    <div class="alert alert-success" style="background:#d4edda; color:#155724; padding:10px; border-radius:5px; margin-bottom:15px;">Selected items deleted successfully.</div>
<?php endif; ?>

<form method="POST" onsubmit="return confirm('Are you sure you want to delete all selected items?');">
<div style="margin-bottom: 15px;">
    <button type="submit" name="bulk_delete" class="btn btn-danger" style="background:#dc3545; border:none; padding:8px 16px; border-radius:4px; color:white; font-weight:bold; cursor:pointer;">🗑 Delete Selected</button>
</div>
<div class="table-responsive">
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_users" onclick="toggleSelectAll_users(this)"></th>
                <th style="width:40px;">#</th>
                <th>User</th>
                <th>Email</th>
                <th>Role</th>
                <th>Posts</th>
                <th>Comments</th>
                <th>ID</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = $offset + 1; foreach ($users as $u): ?>
            <tr>
                <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $u['id'] ?>" class="chk_users"></td>
                    <td style="color:rgba(255,255,255,0.3); text-align:center;"><?= $no++ ?></td>
                <td>
                    <div class="user-cell">
                        <?php if ($u['avatar']): ?>
                            <img src="../uploads/<?= htmlspecialchars($u['avatar']) ?>" class="user-avatar">
                        <?php else: ?>
                            <div class="user-avatar-placeholder"><?= strtoupper(substr($u['username'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <div class="user-info">
                            <strong><?= htmlspecialchars($u['username']) ?></strong>
                            <?php if (!empty($u['wallet_address'])): ?>
                                <small><?= substr($u['wallet_address'], 0, 10) ?>...</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <td style="font-size:0.85rem; color:rgba(255,255,255,0.5);"><?= htmlspecialchars($u['email'] ?? '') ?></td>
                <td>
                    <?php $role = $u['role'] ?? 'user'; ?>
                    <span class="badge <?= $role === 'admin' ? 'badge-green' : 'badge-gray' ?>">
                        <?= ucfirst($role) ?>
                    </span>
                </td>
                <td style="text-align:center;"><?= $u['post_count'] ?></td>
                <td style="text-align:center;"><?= $u['comment_count'] ?></td>
                <td style="font-size:0.82rem; color:rgba(255,255,255,0.4);">User #<?= $u['id'] ?></td>
                <td>
                    <?php $banned = !empty($u['is_banned']); ?>
                    <span class="badge <?= $banned ? 'badge-red' : 'badge-green' ?>">
                        <?= $banned ? 'Banned' : 'Active' ?>
                    </span>
                </td>
                <td>
                    <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                        <a href="../user.php?username=<?= urlencode($u['username']) ?>" target="_blank"
                           class="btn btn-sm btn-outline" title="View Profile">👤</a>
                        <?php if ($banned): ?>
                            <a href="users.php?unban=<?= $u['id'] ?>" class="btn btn-sm btn-success"
                               onclick="return confirm('Unban this user?')">Unban</a>
                        <?php else: ?>
                            <a href="users.php?ban=<?= $u['id'] ?>" class="btn btn-sm btn-warning"
                               onclick="return confirm('Ban this user?')">Ban</a>
                        <?php endif; ?>
                        <?php if (($u['role'] ?? 'user') === 'admin'): ?>
                            <?php if ($u['id'] != $_SESSION['admin_id']): ?>
                            <a href="users.php?demote=<?= $u['id'] ?>" class="btn btn-sm btn-outline"
                               onclick="return confirm('Demote to regular user?')">Demote</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="users.php?promote=<?= $u['id'] ?>" class="btn btn-sm btn-success"
                               onclick="return confirm('Promote this user to admin?')">Promote</a>
                        <?php endif; ?>
                        <?php if ($u['id'] != $_SESSION['admin_id']): ?>
                        <a href="users.php?delete=<?= $u['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this user permanently? This cannot be undone.')">Delete</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($users) === 0): ?>
            <tr><td colspan="10" style="text-align:center; color:rgba(255,255,255,0.3); padding:2rem;">No users found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_users(source) {
    let checkboxes = document.querySelectorAll('.chk_users');
    for(let i=0, n=checkboxes.length;i<n;i++) {
        checkboxes[i].checked = source.checked;
    }
}
</script>


<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1) {
            $i = 1;
            ?><a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
            if ($start_page > 2) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?><a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php 
        endfor; 
        
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
            $i = $total_pages;
            ?><a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
        }
        ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

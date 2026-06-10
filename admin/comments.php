<?php

require_once '../config/db.php';

// ── Handle all redirect-based actions BEFORE any output ────────────────────────

// Bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("DELETE FROM comments WHERE id IN ($placeholders)")->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}

// Delete single comment
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: comments.php?msg=deleted");
    exit;
}

// ── All actions done — now safe to output HTML ─────────────────────────────────
require_once 'includes/header.php';

// ── Filter & Pagination ────────────────────────────────────────────────────────
$search  = trim($_GET['search'] ?? '');
$filter  = $_GET['filter'] ?? 'all'; // all | reported
$limit   = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $limit;

$where_clauses = [];
$params = [];

if ($search) {
    $where_clauses[] = "c.content LIKE :s";
    $params[':s'] = '%' . $search . '%';
}

if ($filter === 'reported') {
    $where_clauses[] = "EXISTS (SELECT 1 FROM reports r WHERE r.entity_type = 'comment' AND r.entity_id = c.id)";
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM comments c $where_sql");
$total_stmt->execute($params);
$total_rows  = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$stmt = $pdo->prepare("
    SELECT c.*,
        u.username, u.avatar,
        (SELECT COUNT(*) FROM reports r WHERE r.entity_type = 'comment' AND r.entity_id = c.id) AS report_count
    FROM comments c
    LEFT JOIN users u ON u.id = c.user_id
    $where_sql
    ORDER BY c.created_at DESC
    LIMIT :lim OFFSET :off
");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$comments = $stmt->fetchAll();
?>

<div class="admin-header">
    <h2><i data-lucide="message-circle"></i> Comment Management</h2>
    <span style="color:rgba(255,255,255,0.4); font-size:0.9rem;"><?= number_format($total_rows) ?> comments</span>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-success">Comment deleted successfully.</div>
<?php endif; ?>

<!-- Filters -->
<form method="GET" class="filter-bar" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:280px;" placeholder="Search content...">
    <select name="filter" class="form-control live-search-input" style="width:auto;">
        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Comments</option>
        <option value="reported" <?= $filter === 'reported' ? 'selected' : '' ?>>Reported Only</option>
    </select>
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
                <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $c['id'] ?>" class="chk_comments"></td>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_comments" onclick="toggleSelectAll_comments(this)"></th>
                <th style="width:40px;">#</th>
                <th>Author</th>
                <th>Content</th>
                <th>Post</th>
                <th>Reports</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = $offset + 1; foreach ($comments as $c): ?>
            <tr>
                <td style="color:rgba(255,255,255,0.3); text-align:center;"><?= $no++ ?></td>
                <td>
                    <div class="user-cell">
                        <?php if (!empty($c['avatar'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($c['avatar']) ?>" class="user-avatar">
                        <?php else: ?>
                            <div class="user-avatar-placeholder"><?= strtoupper(substr($c['username'] ?? '?', 0, 1)) ?></div>
                        <?php endif; ?>
                        <div class="user-info">
                            <strong><?= htmlspecialchars($c['username'] ?? 'Deleted') ?></strong>
                        </div>
                    </div>
                </td>
                <td style="max-width:300px; color:rgba(255,255,255,0.7); font-size:0.88rem;">
                    <?= htmlspecialchars(mb_strimwidth($c['content'], 0, 120, '...')) ?>
                </td>
                <td>
                    <?php if ($c['entity_type'] === 'community'): ?>
                        <a href="../community_post.php?id=<?= $c['entity_id'] ?>" target="_blank"
                           class="btn btn-sm btn-outline">View Post ↗</a>
                    <?php else: ?>
                        <span style="font-size:0.8rem; color:rgba(255,255,255,0.3);"><?= ucfirst($c['entity_type']) ?> #<?= $c['entity_id'] ?></span>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <?php if ($c['report_count'] > 0): ?>
                        <span class="badge badge-red"><?= $c['report_count'] ?> report<?= $c['report_count'] > 1 ? 's' : '' ?></span>
                    <?php else: ?>
                        <span style="color:rgba(255,255,255,0.2);">—</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:0.82rem; color:rgba(255,255,255,0.4);"><?= date('M d, Y H:i', strtotime($c['created_at'])) ?></td>
                <td>
                    <a href="comments.php?delete=<?= $c['id'] ?>&<?= http_build_query(array_filter(['search'=>$search,'filter'=>$filter,'page'=>$page])) ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Delete this comment permanently?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($comments) === 0): ?>
            <tr><td colspan="7" style="text-align:center; color:rgba(255,255,255,0.3); padding:2rem;">No comments found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_comments(source) {
    let checkboxes = document.querySelectorAll('.chk_comments');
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
            ?><a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . $filter : '' ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
            if ($start_page > 2) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?><a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . $filter : '' ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php 
        endfor; 
        
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
            $i = $total_pages;
            ?><a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . $filter : '' ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
        }
        ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

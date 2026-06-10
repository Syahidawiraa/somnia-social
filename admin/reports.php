<?php


require_once '../config/db.php';

// Bulk delete logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ('reports' === 'community_feed' || 'reports' === 'comments') {
        $stmt = $pdo->prepare("UPDATE reports SET deleted_at = NOW() WHERE id IN ($placeholders)");
    } else {
        $stmt = $pdo->prepare("DELETE FROM reports WHERE id IN ($placeholders)");
    }
    $stmt->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// ── Handle Dismiss ─────────────────────────────────────────────────────────────
if (isset($_GET['dismiss']) && is_numeric($_GET['dismiss'])) {
    $pdo->prepare("DELETE FROM reports WHERE id = ?")->execute([(int)$_GET['dismiss']]);
    header("Location: reports.php?msg=dismissed");
    exit;
}

// ── Handle Dismiss All ─────────────────────────────────────────────────────────
if (isset($_GET['dismiss_all'])) {
    $pdo->exec("DELETE FROM reports");
    header("Location: reports.php?msg=all_dismissed");
    exit;
}

// ── Handle Delete Reported Content ────────────────────────────────────────────
if (isset($_GET['delete_content']) && is_numeric($_GET['delete_content']) && isset($_GET['type'])) {
    $rid  = (int)$_GET['delete_content'];
    $type = $_GET['type'];

    $report_stmt = $pdo->prepare("SELECT entity_type, entity_id FROM reports WHERE id = ?");
    $report_stmt->execute([$rid]);
    $report = $report_stmt->fetch();

    if ($report) {
        if ($report['entity_type'] === 'post') {
            $pdo->prepare("UPDATE community_feed SET deleted_at = NOW() WHERE id = ?")->execute([$report['entity_id']]);
            $pdo->prepare("DELETE FROM reports WHERE entity_type = 'post' AND entity_id = ?")->execute([$report['entity_id']]);
        } elseif ($report['entity_type'] === 'comment') {
            $pdo->prepare("UPDATE comments SET deleted_at = NOW() WHERE id = ?")->execute([$report['entity_id']]);
            $pdo->prepare("DELETE FROM reports WHERE entity_type = 'comment' AND entity_id = ?")->execute([$report['entity_id']]);
        }
    }
    header("Location: reports.php?msg=content_deleted");
    exit;
}

require_once 'includes/header.php';


// ── Filters & Pagination ───────────────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all'; // all | post | comment
$limit  = 20;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$where_clauses = [];
$params = [];

if ($filter !== 'all') {
    $where_clauses[] = "r.entity_type = :ft";
    $params[':ft'] = $filter;
}

if ($search) {
    // r.reporter_id is joined to u.username
    $where_clauses[] = "(u.username LIKE :s OR r.reason LIKE :s OR r.category LIKE :s)";
    $params[':s'] = '%' . $search . '%';
}

$where = $where_clauses ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Notice we use the same JOIN for count to support username search
$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM reports r LEFT JOIN users u ON u.id = r.reporter_id $where");
$total_stmt->execute($params);
$total_rows  = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$stmt = $pdo->prepare("
    SELECT r.*,
        u.username AS reporter_name,
        u.avatar   AS reporter_avatar
    FROM reports r
    LEFT JOIN users u ON u.id = r.reporter_id
    $where
    ORDER BY r.created_at DESC
    LIMIT :lim OFFSET :off
");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$reports = $stmt->fetchAll();

// Build content preview for each report
foreach ($reports as &$r) {
    $r['preview'] = '';
    $r['view_url'] = '#';
    if ($r['entity_type'] === 'post') {
        $ps = $pdo->prepare("SELECT content FROM community_feed WHERE id = ?");
        $ps->execute([$r['entity_id']]);
        $post = $ps->fetchColumn();
        $r['preview'] = $post ? mb_strimwidth($post, 0, 100, '...') : '[Post deleted]';
        $r['view_url'] = '../community_post.php?id=' . $r['entity_id'];
    } elseif ($r['entity_type'] === 'comment') {
        $cs = $pdo->prepare("SELECT content FROM comments WHERE id = ?");
        $cs->execute([$r['entity_id']]);
        $comment = $cs->fetchColumn();
        $r['preview'] = $comment ? mb_strimwidth($comment, 0, 100, '...') : '[Comment deleted]';
        // find parent post
        $cp = $pdo->prepare("SELECT entity_id FROM comments WHERE id = ?");
        $cp->execute([$r['entity_id']]);
        $pid = $cp->fetchColumn();
        $r['view_url'] = $pid ? '../community_post.php?id=' . $pid . '#comments' : '#';
    }
}
unset($r);
?>

<div class="admin-header">
    <h2><i data-lucide="flag"></i> Reports Management</h2>
    <div style="display:flex; gap:0.75rem; align-items:center;">
        <span style="color:rgba(255,255,255,0.4); font-size:0.9rem;"><?= number_format($total_rows) ?> total reports</span>
        <?php if ($total_rows > 0): ?>
            <a href="reports.php?dismiss_all=1" class="btn btn-sm btn-outline"
               onclick="return confirm('Dismiss ALL <?= $total_rows ?> reports? This cannot be undone.')">
               Dismiss All
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php $msgs = ['dismissed'=>'Report dismissed.','all_dismissed'=>'All reports dismissed.','content_deleted'=>'Reported content deleted and report closed.']; ?>
    <div class="alert alert-success"><?= $msgs[$_GET['msg']] ?? 'Done.' ?></div>
<?php endif; ?>

<!-- Filters -->
<form method="GET" class="filter-bar" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:280px;" placeholder="Search reports...">
    <select name="filter" class="form-control live-search-input" style="width:auto;">
        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Types</option>
        <option value="post" <?= $filter === 'post' ? 'selected' : '' ?>>Posts Only</option>
        <option value="comment" <?= $filter === 'comment' ? 'selected' : '' ?>>Comments Only</option>
    </select>
</form>

<?php if (count($reports) === 0): ?>
    <div class="panel">
        <div class="panel-body" style="text-align:center; padding:3rem; color:rgba(255,255,255,0.3);">
            <div style="font-size:3rem;">✅</div>
            <p style="margin-top:1rem; font-size:1.1rem;">No reports found. The community is clean!</p>
        </div>
    </div>
<?php else: ?>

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
                <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $r['id'] ?>" class="chk_reports"></td>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_reports" onclick="toggleSelectAll_reports(this)"></th>
                <th style="width:40px;">#</th>
                <th>Reporter</th>
                <th>Type</th>
                <th>Category</th>
                <th>Reported Content Preview</th>
                <th>Reason</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = $offset + 1; foreach ($reports as $r): ?>
            <tr>
                <td style="color:rgba(255,255,255,0.3); text-align:center;"><?= $no++ ?></td>
                <td>
                    <div class="user-cell">
                        <?php if (!empty($r['reporter_avatar'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($r['reporter_avatar']) ?>" class="user-avatar">
                        <?php else: ?>
                            <div class="user-avatar-placeholder"><?= strtoupper(substr($r['reporter_name'] ?? '?', 0, 1)) ?></div>
                        <?php endif; ?>
                        <span style="font-size:0.88rem; color:#fff;"><?= htmlspecialchars($r['reporter_name'] ?? 'Unknown') ?></span>
                    </div>
                </td>
                <td>
                    <span class="badge <?= $r['entity_type'] === 'comment' ? 'badge-yellow' : '' ?>">
                        <?= ucfirst($r['entity_type']) ?>
                    </span>
                </td>
                <td>
                    <span style="font-size:0.82rem; color:rgba(255,255,255,0.6);">
                        <?= htmlspecialchars($r['category']) ?>
                    </span>
                </td>
                <td style="max-width:220px; font-size:0.82rem; color:rgba(255,255,255,0.5);">
                    <?= htmlspecialchars($r['preview']) ?>
                    <?php if ($r['view_url'] !== '#'): ?>
                        <br><a href="<?= $r['view_url'] ?>" target="_blank"
                               style="color:var(--color-primary); font-size:0.78rem;">View ↗</a>
                    <?php endif; ?>
                </td>
                <td style="max-width:180px; font-size:0.82rem; color:rgba(255,255,255,0.5);">
                    <?= htmlspecialchars(mb_strimwidth($r['reason'] ?? '', 0, 80, '...')) ?>
                </td>
                <td style="font-size:0.8rem; color:rgba(255,255,255,0.4); white-space:nowrap;">
                    <?= date('M d, Y', strtotime($r['created_at'])) ?>
                </td>
                <td>
                    <div style="display:flex; gap:0.4rem; flex-direction:column;">
                        <a href="reports.php?delete_content=<?= $r['id'] ?>&type=<?= $r['entity_type'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete the reported content and close this report?')">
                           Delete Content
                        </a>
                        <a href="reports.php?dismiss=<?= $r['id'] ?>"
                           class="btn btn-sm btn-outline"
                           onclick="return confirm('Dismiss this report (no action taken)?')">
                           Dismiss
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_reports(source) {
    let checkboxes = document.querySelectorAll('.chk_reports');
    for(let i=0, n=checkboxes.length;i<n;i++) {
        checkboxes[i].checked = source.checked;
    }
}
</script>


<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php
        $qs = $search ? '&search=' . urlencode($search) : '';
        if ($filter !== 'all') $qs .= '&filter=' . urlencode($filter);
        
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1) {
            $i = 1;
            ?><a href="?page=<?= $i ?><?= $qs ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
            if ($start_page > 2) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?><a href="?page=<?= $i ?><?= $qs ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php 
        endfor; 
        
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
            $i = $total_pages;
            ?><a href="?page=<?= $i ?><?= $qs ?>"
           class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
        }
        ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

<?php


require_once '../config/db.php';

// Bulk delete logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ('community_feed' === 'community_feed' || 'community_feed' === 'comments') {
        $stmt = $pdo->prepare("UPDATE community_feed SET deleted_at = NOW() WHERE id IN ($placeholders)");
    } else {
        $stmt = $pdo->prepare("DELETE FROM community_feed WHERE id IN ($placeholders)");
    }
    $stmt->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// Delete logic
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE community_feed SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: community.php?msg=deleted");
    exit;
}

require_once 'includes/header.php';

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE author_name LIKE :s OR content LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM community_feed $where");
$total_stmt->execute($params);
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$stmt = $pdo->prepare("SELECT * FROM community_feed $where ORDER BY author_name ASC LIMIT :limit OFFSET :offset");
if ($search) $stmt->bindValue(':s', '%' . $search . '%');
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$feeds = $stmt->fetchAll();
?>
<div class="admin-header">
    <h2><i data-lucide="message-square"></i> Manage Community Feed</h2>
    <a href="add_feed.php" class="btn btn-primary">+ Add Feed</a>
</div>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search feeds...">
</form>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-success" style="background:#d4edda; color:#155724;">Feed deleted successfully.</div>
<?php endif; ?>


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
                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_community_feed" onclick="toggleSelectAll_community_feed(this)"></th>
                <th style="width: 50px; text-align: center;">No.</th>
                <th>Image</th>
                <th>Author</th>
                <th>Type</th>
                <th>Content Preview</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = $offset + 1;
            foreach ($feeds as $f): 
            ?>
                <tr>
                    <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $f['id'] ?>" class="chk_community_feed"></td>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td>
                        <?php if($f['image']): ?>
                            <img src="../uploads/<?= htmlspecialchars($f['image']) ?>" style="width:50px; height:50px; object-fit:cover; border-radius:4px; border:1px solid #333;">
                        <?php else: ?>
                            <div style="width:50px; height:50px; background:#111; border-radius:4px; display:flex; align-items:center; justify-content:center; font-size:0.7rem; color:var(--color-text-muted);">No Img</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php if ($f['author_avatar']): ?>
                                <img src="../uploads/<?= htmlspecialchars($f['author_avatar']) ?>" style="width:30px; height:30px; border-radius:50%; object-fit:cover; border:1px solid #333;">
                            <?php else: ?>
                                <div style="width:30px; height:30px; border-radius:50%; background:#222; display:flex; align-items:center; justify-content:center; font-size:0.8rem; font-weight:bold; border:1px solid #333;">
                                    <?= strtoupper(substr($f['author_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:bold; color:var(--color-text-main);"><?= htmlspecialchars($f['author_name']) ?></div>
                                <div style="font-size:0.85rem; color:var(--color-text-muted);">@<?= htmlspecialchars($f['author_handle']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="category"><?= htmlspecialchars($f['type']) ?></span>
                    </td>
                    <td style="color:var(--color-text-muted); font-size:0.9rem;">
                        <?= htmlspecialchars(substr($f['content'],0,60)) ?>...
                    </td>
                    <td>
                        <a href="edit_feed.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-outline" style="margin-right: 5px;">Edit</a>
                        <a href="community.php?delete=<?= $f['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this feed?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if(count($feeds) == 0): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--color-text-muted);">No feeds found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_community_feed(source) {
    let checkboxes = document.querySelectorAll('.chk_community_feed');
    for(let i=0, n=checkboxes.length;i<n;i++) {
        checkboxes[i].checked = source.checked;
    }
}
</script>


<?php if ($total_pages > 1): ?>
<div class="pagination" style="margin-top: 1.5rem; display: flex; gap: 0.5rem; justify-content: center;">
    <?php 
    $qs = $search ? '&search=' . urlencode($search) : '';
    $start_page = max(1, $page - 2);
    $end_page = min($total_pages, $page + 2);
    if ($start_page > 1) {
        ?><a href="?page=1<?= $qs ?>" class="btn" style="background: #222; border: 1px solid #444; padding: 0.3rem 0.8rem; font-weight: bold;">1</a><?php
        if ($start_page > 2) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
    }
    for ($i = $start_page; $i <= $end_page; $i++): 
    ?>
        <a href="?page=<?= $i ?><?= $qs ?>" class="btn <?= $i == $page ? 'btn-primary' : '' ?>" style="<?= $i != $page ? 'background: #222; border: 1px solid #444;' : '' ?> padding: 0.3rem 0.8rem; font-weight: bold;"><?= $i ?></a>
    <?php 
    endfor; 
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
        ?><a href="?page=<?= $total_pages ?><?= $qs ?>" class="btn" style="background: #222; border: 1px solid #444; padding: 0.3rem 0.8rem; font-weight: bold;"><?= $total_pages ?></a><?php
    }
    ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

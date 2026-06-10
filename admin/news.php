<?php


require_once '../config/db.php';

// Bulk delete logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ('news' === 'community_feed' || 'news' === 'comments') {
        $stmt = $pdo->prepare("UPDATE news SET deleted_at = NOW() WHERE id IN ($placeholders)");
    } else {
        $stmt = $pdo->prepare("DELETE FROM news WHERE id IN ($placeholders)");
    }
    $stmt->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}
require_once 'includes/header.php';


$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE title LIKE :s OR author LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM news $where");
$total_stmt->execute($params);
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$stmt = $pdo->prepare("SELECT * FROM news $where ORDER BY title ASC LIMIT :limit OFFSET :offset");
if ($search) $stmt->bindValue(':s', '%' . $search . '%');
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$news_list = $stmt->fetchAll();
?>

<div class="admin-header">
    <h2><i data-lucide="newspaper"></i> News Management</h2>
    <a href="add.php" class="btn btn-primary">+ Add News</a>
</div>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search news...">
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
                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_news" onclick="toggleSelectAll_news(this)"></th>
                <th style="width: 50px; text-align: center;">No.</th>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = $offset + 1;
            foreach ($news_list as $news): 
            ?>
            <tr>
                <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $news['id'] ?>" class="chk_news"></td>
                    <td style="text-align: center;"><?= $no++ ?></td>
                <td><?= htmlspecialchars($news['title']) ?></td>
                <td><span class="category"><?= htmlspecialchars($news['category']) ?></span></td>
                <td><?= htmlspecialchars($news['author']) ?></td>
                <td><?= date('Y-m-d', strtotime($news['created_at'])) ?></td>
                <td>
                    <a href="edit.php?id=<?= $news['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                    <a href="delete.php?id=<?= $news['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this news?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(count($news_list) === 0): ?>
            <tr>
                <td colspan="6" style="text-align:center; padding:2rem; color:rgba(255,255,255,0.3);">No news published yet.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_news(source) {
    let checkboxes = document.querySelectorAll('.chk_news');
    for(let i=0, n=checkboxes.length;i<n;i++) {
        checkboxes[i].checked = source.checked;
    }
}
</script>


<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php
        $qs = $search ? '&search=' . urlencode($search) : '';
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1) {
            $i = 1;
            ?><a href="?page=<?= $i ?><?= $qs ?>" class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
            if ($start_page > 2) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?><a href="?page=<?= $i ?><?= $qs ?>" class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php 
        endfor; 
        
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
            }
            $i = $total_pages;
            ?><a href="?page=<?= $i ?><?= $qs ?>" class="<?= $i == $page ? 'active-page' : '' ?>"><?= $i ?></a><?php
        }
        ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

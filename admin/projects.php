<?php


require_once '../config/db.php';

// Bulk delete logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ('ecosystem_projects' === 'community_feed' || 'ecosystem_projects' === 'comments') {
        $stmt = $pdo->prepare("UPDATE ecosystem_projects SET deleted_at = NOW() WHERE id IN ($placeholders)");
    } else {
        $stmt = $pdo->prepare("DELETE FROM ecosystem_projects WHERE id IN ($placeholders)");
    }
    $stmt->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}
session_start();
require_once '../config/db.php';

// Check if user is logged in
$current_page = basename($_SERVER['PHP_SELF']);
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Get image to delete
    $stmt = $pdo->prepare("SELECT image FROM ecosystem_projects WHERE id = ?");
    $stmt->execute([$id]);
    $project = $stmt->fetch();
    
    if ($project && $project['image']) {
        $file_path = "../uploads/" . $project['image'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM ecosystem_projects WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: projects.php?msg=deleted");
    exit;
}

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE title LIKE :s OR category LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM ecosystem_projects $where");
$total_stmt->execute($params);
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Get all projects
$stmt = $pdo->prepare("SELECT * FROM ecosystem_projects $where ORDER BY title ASC LIMIT :limit OFFSET :offset");
if ($search) $stmt->bindValue(':s', '%' . $search . '%');
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$projects = $stmt->fetchAll();

require_once 'includes/header.php';

?>

<div class="admin-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
    <h2><i data-lucide="rocket"></i> Ecosystem Projects</h2>
    <a href="add_project.php" class="btn btn-primary">+ Add Project</a>
</div>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search projects...">
</form>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-success" style="background:#d4edda; color:#155724; padding:1rem; border-radius:4px; margin-bottom:1rem;">Project deleted successfully.</div>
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
                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_ecosystem_projects" onclick="toggleSelectAll_ecosystem_projects(this)"></th>
                <th style="width: 50px; text-align: center;">No.</th>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($projects) > 0): ?>
                <?php 
                $no = $offset + 1;
                foreach ($projects as $project): 
                ?>
                <tr>
                    <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $p['id'] ?>" class="chk_ecosystem_projects"></td>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td style="font-weight:bold;">
                        <?= htmlspecialchars($project['title']) ?>
                    </td>
                    <td>
                        <span class="category"><?= htmlspecialchars($project['category']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($project['status']) ?></td>
                    <td>
                        <a href="edit_project.php?id=<?= $project['id'] ?>" class="btn btn-sm btn-edit" style="margin-right:1rem;">Edit</a>
                        <a href="projects.php?delete=<?= $project['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this project?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding:2rem; color:var(--color-text-muted);">No projects found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_ecosystem_projects(source) {
    let checkboxes = document.querySelectorAll('.chk_ecosystem_projects');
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

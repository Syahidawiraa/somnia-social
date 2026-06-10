<?php


require_once '../config/db.php';

// Bulk delete logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ('events' === 'community_feed' || 'events' === 'comments') {
        $stmt = $pdo->prepare("UPDATE events SET deleted_at = NOW() WHERE id IN ($placeholders)");
    } else {
        $stmt = $pdo->prepare("DELETE FROM events WHERE id IN ($placeholders)");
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
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT image FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $event = $stmt->fetch();
    if ($event && $event['image']) {
        @unlink("../uploads/" . $event['image']);
    }
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: events.php?msg=deleted");
    exit;
}

require_once 'includes/header.php';

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE title LIKE :s OR type LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM events $where");
$total_stmt->execute($params);
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$stmt = $pdo->prepare("SELECT * FROM events $where ORDER BY title ASC LIMIT :limit OFFSET :offset");
if ($search) $stmt->bindValue(':s', '%' . $search . '%');
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$events = $stmt->fetchAll();
?>
<div class="admin-header">
    <h2><i data-lucide="calendar-check"></i> Manage Events</h2>
    <a href="add_event.php" class="btn btn-primary">+ Add Event</a>
</div>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search events...">
</form>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-success" style="background:#d4edda; color:#155724;">Event deleted successfully.</div>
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
                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_events" onclick="toggleSelectAll_events(this)"></th>
                <th style="width: 50px; text-align: center;">No.</th>
                <th>Cover</th>
                <th>Title</th>
                <th>Type</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = $offset + 1;
            foreach ($events as $e): 
            ?>
                <tr>
                    <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $e['id'] ?>" class="chk_events"></td>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td>
                        <?php if($e['image']): ?>
                            <img src="../uploads/<?= htmlspecialchars($e['image'] ?? '') ?>" style="width:60px; height:40px; object-fit:cover; border-radius:4px; border:1px solid #333;">
                        <?php else: ?>
                            <div style="width:60px; height:40px; background:#111; border-radius:4px; display:flex; align-items:center; justify-content:center; font-size:0.7rem; color:var(--color-text-muted);">No Img</div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:bold;"><?= htmlspecialchars($e['title'] ?? '') ?></td>
                    <td>
                        <span class="category"><?= htmlspecialchars($e['type'] ?? '') ?></span>
                    </td>
                    <td style="color:var(--color-text-muted);"><?= date('M d, Y H:i', strtotime($e['start_date'])) ?></td>
                    <td style="color:var(--color-text-muted);">
                        <?php 
                        if ($e['end_date']) {
                            echo date('M d, Y H:i', strtotime($e['end_date']));
                            if ($e['status'] == 'Active') {
                                $diff = strtotime($e['end_date']) - time();
                                if ($diff > 0) {
                                    $hours = floor($diff / 3600);
                                    if ($hours >= 24) {
                                        $days = floor($hours / 24);
                                        $rem_hours = $hours % 24;
                                        echo "<br><small style='color:var(--color-primary); font-weight:bold;'>({$days}d {$rem_hours}h left)</small>";
                                    } else {
                                        echo "<br><small style='color:var(--color-primary); font-weight:bold;'>({$hours}h left)</small>";
                                    }
                                } else {
                                    echo "<br><small style='color:#ff3333; font-weight:bold;'>(Time's up!)</small>";
                                }
                            }
                        } else {
                            echo '<span style="color:#666;">TBA</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <span style="font-size:0.8rem; font-weight:bold; color: <?= ($e['status'] ?? '') == 'Active' ? '#00ff00' : '#ff3333' ?>;"><?= htmlspecialchars($e['status'] ?? '') ?></span>
                    </td>
                    <td class="table-actions">
                        <?php if ($e['status'] == 'Ended'): ?>
                            <a href="manage_winners.php?event_id=<?= $e['id'] ?>" class="btn btn-sm" style="background:#00ffcc; color:#000;">Winners</a>
                        <?php endif; ?>
                        <a href="edit_event.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="events.php?delete=<?= $e['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this event?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if(count($events) == 0): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--color-text-muted);">No events found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_events(source) {
    let checkboxes = document.querySelectorAll('.chk_events');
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

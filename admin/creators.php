<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// Handle Hide
if (isset($_GET['hide'])) {
    $stmt = $pdo->prepare("UPDATE users SET hide_from_leaderboard = 1 WHERE id = ?");
    $stmt->execute([(int)$_GET['hide']]);
    header("Location: creators.php?msg=hidden");
    exit;
}

// Handle Unhide
if (isset($_GET['unhide'])) {
    $stmt = $pdo->prepare("UPDATE users SET hide_from_leaderboard = 0 WHERE id = ?");
    $stmt->execute([(int)$_GET['unhide']]);
    header("Location: creators.php?msg=unhidden");
    exit;
}

// Fetch Active Top 100 (Max 100 to allow drag and drop across all of them)
$search = trim($_GET['search'] ?? '');
$where_search = $search ? "AND u.username LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$stmt = $pdo->prepare("
    SELECT u.*, COUNT(f.id) as post_count 
    FROM users u 
    LEFT JOIN community_feed f ON u.id = f.user_id 
    WHERE u.hide_from_leaderboard = 0 $where_search
    GROUP BY u.id 
    ORDER BY post_count DESC, u.id ASC 
    LIMIT 100
");
$stmt->execute($params);
$creators = $stmt->fetchAll();

// Fetch Hidden Creators
$stmt_hidden = $pdo->query("SELECT * FROM users WHERE hide_from_leaderboard = 1");
$hidden_creators = $stmt_hidden->fetchAll();

require_once 'includes/header.php';

?>
<div class="admin-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2><i data-lucide="star"></i> Manage Top 100 Creators</h2>
        <span style="color:rgba(255,255,255,0.4); font-size:0.9rem;">The leaderboard automatically ranks creators by total post count.</span>
    </div>
</div>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search top creators...">
</form>

<?php 
$msgs = [
    'reset' => 'Leaderboard reset to organic ranking.',
    'hidden' => 'Creator removed from leaderboard.',
    'unhidden' => 'Creator restored to leaderboard.',
    'updated' => 'Creator roles updated successfully.'
];
if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])): 
?>
    <div class="alert alert-success" style="background:#d4edda; color:#155724;"><?= $msgs[$_GET['msg']] ?></div>
<?php endif; ?>

<div class="table-responsive" style="margin-bottom: 3rem;">
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 50px; text-align: center;">Rank</th>
                <th>Avatar</th>
                <th>Username</th>
                <th>Roles / Badges</th>
                <th>Posts</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="sortable-leaderboard">
            <?php 
            $no = 1;
            foreach ($creators as $c): 
            ?>
                <tr data-id="<?= $c['id'] ?>">
                    <td style="text-align: center;" class="rank-number">#<?= $no++ ?></td>
                    <td>
                        <?php if($c['avatar']): ?>
                            <img src="../uploads/<?= htmlspecialchars($c['avatar']) ?>" style="width:50px; height:50px; object-fit:cover; border-radius:50%; border:1px solid #333;">
                        <?php else: ?>
                            <div style="width:50px; height:50px; background:#111; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1rem; color:var(--color-text-muted); font-weight:bold; border: 1px solid #333;"><?= strtoupper(substr($c['username'],0,1)) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:bold; color:var(--color-text-main);">
                        <?= htmlspecialchars($c['username']) ?>
                    </td>
                    <td>
                        <?php if(!empty($c['roles'])): ?>
                            <?php foreach (explode(',', $c['roles']) as $role): ?>
                                <span style="background: rgba(176,38,255,0.15); color: #c466ff; padding: 4px 10px; border-radius: 4px; font-weight: bold; font-size: 0.85rem; border: 1px solid rgba(176,38,255,0.3); display: inline-block; margin-right: 4px;"><?= htmlspecialchars(trim($role)) ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span style="color:#666;">-</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--color-text-muted); font-size:0.9rem;">
                        <?= number_format($c['post_count']) ?>
                    </td>
                    <td>
                        <a href="edit_creator.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline" style="margin-right: 5px;">Edit Roles</a>
                        <a href="?hide=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hide this creator from the public leaderboard?');">Remove</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if(count($creators) == 0): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--color-text-muted);">No creators found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if(count($hidden_creators) > 0): ?>
<div class="admin-header" style="margin-top: 3rem;">
    <h3><i data-lucide="eye-off"></i> Hidden from Leaderboard</h3>
</div>

<div class="table-responsive">
    <table class="data-table">
        <thead>
            <tr>
                <th>Avatar</th>
                <th>Username</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($hidden_creators as $hc): ?>
                <tr>
                    <td>
                        <?php if($hc['avatar']): ?>
                            <img src="../uploads/<?= htmlspecialchars($hc['avatar']) ?>" style="width:40px; height:40px; object-fit:cover; border-radius:50%; border:1px solid #333;">
                        <?php else: ?>
                            <div style="width:40px; height:40px; background:#111; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1rem; color:var(--color-text-muted); font-weight:bold; border: 1px solid #333;"><?= strtoupper(substr($hc['username'],0,1)) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:bold; color:var(--color-text-main);"><?= htmlspecialchars($hc['username']) ?></td>
                    <td>
                        <a href="?unhide=<?= $hc['id'] ?>" class="btn btn-sm btn-success">Restore to Leaderboard</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if (!isset($_GET['event_id'])) {
    header("Location: events.php");
    exit;
}

$event_id = $_GET['event_id'];

// Fetch event details
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event || $event['status'] != 'Ended') {
    // Only allow managing winners for ended events
    header("Location: events.php");
    exit;
}

// Handle Add Winner
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    // Check if we are already at 10 winners
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM event_winners WHERE event_id = ?");
    $countStmt->execute([$event_id]);
    if ($countStmt->fetchColumn() < 10) {
        $name = $_POST['name'];
        $wallet = $_POST['wallet'];
        $prize = $_POST['prize'];
        
        $x_link = !empty($_POST['x_link']) ? $_POST['x_link'] : null;
        
        $profile_image = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $profile_image = uniqid() . '_winner.' . $ext;
                move_uploaded_file($_FILES['profile_image']['tmp_name'], '../uploads/' . $profile_image);
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO event_winners (event_id, name, wallet, prize, profile_image, x_link) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$event_id, $name, $wallet, $prize, $profile_image, $x_link]);
    }
    header("Location: manage_winners.php?event_id=" . $event_id);
    exit;
}

// Handle Delete Winner
if (isset($_GET['delete'])) {
    $del_id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT profile_image FROM event_winners WHERE id = ? AND event_id = ?");
    $stmt->execute([$del_id, $event_id]);
    $img = $stmt->fetchColumn();
    if ($img) @unlink('../uploads/' . $img);
    
    $stmt = $pdo->prepare("DELETE FROM event_winners WHERE id = ? AND event_id = ?");
    $stmt->execute([$del_id, $event_id]);
    header("Location: manage_winners.php?event_id=" . $event_id);
    exit;
}

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Fetch total current winners for validation (unpaginated count)
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM event_winners WHERE event_id = ?");
$countStmt->execute([$event_id]);
$winner_count = $countStmt->fetchColumn();
$total_pages = ceil($winner_count / $limit);

// Fetch paginated winners
$stmt = $pdo->prepare("SELECT * FROM event_winners WHERE event_id = :event_id ORDER BY name ASC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':event_id', $event_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$winners = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="trophy"></i> Manage Winners: <?= htmlspecialchars($event['title']) ?></h2>
    <a href="events.php" class="btn">&lt;&lt; Back to Events</a>
</div>

<?php if ($winner_count < 3): ?>
    <div style="background: rgba(255, 204, 0, 0.2); border: 1px solid #ffcc00; color: #ffcc00; padding: 1rem; border-radius: 4px; margin-bottom: 2rem;">
        <strong>Warning:</strong> You currently have <?= $winner_count ?> winner(s). Please add at least 3 winners for this event as requested.
    </div>
<?php endif; ?>

<div style="display:flex; gap: 2rem;">
    <!-- Add Winner Form -->
    <div style="flex: 1;">
        <div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
            <h3>Add New Winner</h3>
            <?php if ($winner_count >= 10): ?>
                <p style="color:#ff3333; font-weight:bold;">Maximum of 10 winners reached. You cannot add more.</p>
            <?php else: ?>
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Winner Name / Username</label>
                        <input type="text" name="name" required class="form-control" placeholder="e.g. CryptoKing99">
                    </div>
                    
                    <div class="form-group">
                        <label>Wallet Address (Optional)</label>
                        <input type="text" name="wallet" class="form-control" placeholder="0x...">
                    </div>
                    
                    <div class="form-group">
                        <label>X (Twitter) Link (Optional)</label>
                        <input type="url" name="x_link" class="form-control" placeholder="https://x.com/username">
                    </div>

                    <div class="form-group">
                        <label>Prize Won</label>
                        <input type="text" name="prize" required class="form-control" placeholder="e.g. 500 SOM, 1st Place NFT">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label>Profile Picture</label>
                        <input type="file" name="profile_image" accept="image/*" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn" style="background:#00ffcc; color:#000; width:100%;">Add Winner</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Current Winners List -->
    <div style="flex: 2;">
        <div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
            <h3>Current Winners (<?= $winner_count ?>/10)</h3>
            <?php if ($winner_count == 0): ?>
                <p style="color:var(--color-text-muted);">No winners added yet.</p>
            <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;">No.</th>
                            <th>Profile</th>
                            <th>Name / Wallet</th>
                            <th>Prize</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = $offset + 1;
                        foreach ($winners as $w): 
                        ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++ ?></td>
                                <td>
                                    <?php if ($w['profile_image']): ?>
                                        <img src="../uploads/<?= htmlspecialchars($w['profile_image']) ?>" style="width:40px; height:40px; border-radius:50%; object-fit:cover; border:1px solid #444;">
                                    <?php else: ?>
                                        <div style="width:40px; height:40px; background:#222; border-radius:50%; display:flex; align-items:center; justify-content:center; border:1px solid #444;">
                                            <?= strtoupper(substr($w['name'], 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight:bold; color:var(--color-text-main);">
                                        <?= htmlspecialchars($w['name']) ?>
                                        <?php if ($w['x_link']): ?>
                                            <a href="<?= htmlspecialchars($w['x_link']) ?>" target="_blank" style="color:#00ffcc; font-size:0.8rem; margin-left:0.5rem;">[X]</a>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:0.85rem; color:var(--color-text-muted);"><?= htmlspecialchars($w['wallet']) ?></div>
                                </td>
                                <td style="color:var(--color-primary); font-weight:bold;">
                                    <?= htmlspecialchars($w['prize']) ?>
                                </td>
                                <td>
                                    <a href="manage_winners.php?event_id=<?= $event_id ?>&delete=<?= $w['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this winner?');">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($total_pages > 1): ?>
                <div class="pagination" style="margin-top: 1.5rem; display: flex; gap: 0.5rem; justify-content: center;">
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    if ($start_page > 1) {
                        ?><a href="?event_id=<?= $event_id ?>&page=1" class="btn" style="background: #222; border: 1px solid #444; padding: 0.3rem 0.8rem; font-weight: bold;">1</a><?php
                        if ($start_page > 2) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
                    }
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <a href="?event_id=<?= $event_id ?>&page=<?= $i ?>" class="btn <?= $i == $page ? 'btn-primary' : '' ?>" style="<?= $i != $page ? 'background: #222; border: 1px solid #444;' : '' ?> padding: 0.3rem 0.8rem; font-weight: bold;"><?= $i ?></a>
                    <?php 
                    endfor; 
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
                        ?><a href="?event_id=<?= $event_id ?>&page=<?= $total_pages ?>" class="btn" style="background: #222; border: 1px solid #444; padding: 0.3rem 0.8rem; font-weight: bold;"><?= $total_pages ?></a><?php
                    }
                    ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

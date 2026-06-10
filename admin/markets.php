<?php


require_once '../config/db.php';

// Bulk delete logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = array_map('intval', $_POST['delete_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ('prediction_markets' === 'community_feed' || 'prediction_markets' === 'comments') {
        $stmt = $pdo->prepare("UPDATE prediction_markets SET deleted_at = NOW() WHERE id IN ($placeholders)");
    } else {
        $stmt = $pdo->prepare("DELETE FROM prediction_markets WHERE id IN ($placeholders)");
    }
    $stmt->execute($ids);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?msg=bulk_deleted');
    exit;
}
session_start();
require_once '../config/db.php';
require_once '../includes/SomniaAgent.php';

// Cek autentikasi & otorisasi admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
$stmt = $pdo->prepare("SELECT role, roles FROM users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$roles_json = $user ? ($user['roles'] ?: '[]') : '[]';
$roles = json_decode($roles_json, true) ?: [];

if (!$user || ($user['role'] !== 'admin' && !in_array('admin', $roles))) {
    header("Location: ../index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'ai_create') {
        $topic = $_POST['topic'] ?? '';
        if (!empty($topic)) {
            $json_str = SomniaAgent::createPredictionMarket($topic);
            
            // Extract JSON from potential markdown blocks
            $json_str = preg_replace('/```json\s*/', '', $json_str);
            $json_str = preg_replace('/```\s*/', '', $json_str);
            
            $data = json_decode(trim($json_str), true);
            if ($data && isset($data['title'])) {
                $stmt = $pdo->prepare("INSERT INTO prediction_markets (creator_id, title, start_date, end_date, oracle_source) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['admin_id'],
                    $data['title'],
                    $data['start_date'] ?? date('Y-m-d H:i:s'),
                    $data['end_date'] ?? date('Y-m-d H:i:s', strtotime('+7 days')),
                    $data['oracle_source'] ?? 'General News'
                ]);

                $market_id = $pdo->lastInsertId();
                $lp_agent_id = 999998; // LP Agent
                
                // Inject initial liquidity: 10,000 shares for YES and NO at $0.50
                $pdo->prepare("INSERT INTO prediction_orders (market_id, user_id, outcome, order_type, price, shares, shares_filled, status) VALUES (?, ?, 'YES', 'sell', 0.50, 10000, 0, 'open')")->execute([$market_id, $lp_agent_id]);
                $pdo->prepare("INSERT INTO prediction_orders (market_id, user_id, outcome, order_type, price, shares, shares_filled, status) VALUES (?, ?, 'NO', 'sell', 0.50, 10000, 0, 'open')")->execute([$market_id, $lp_agent_id]);
                
                $success = "Prediction Market successfully created and Liquidity Provided!";
            } else {
                $error = "AI failed to format the prediction market correctly. Raw output: " . htmlspecialchars($json_str);
            }
        }
    }
}

// Delete logic
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM prediction_orders WHERE market_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM prediction_positions WHERE market_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM prediction_markets WHERE id = ?")->execute([$id]);
    header("Location: markets.php?msg=deleted");
    exit;
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $success = "Prediction market deleted successfully.";
}

$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE title LIKE :s OR oracle_source LIKE :s" : "";
$params = $search ? [':s' => '%' . $search . '%'] : [];

$stmt = $pdo->prepare("SELECT * FROM prediction_markets $where ORDER BY title ASC");
$stmt->execute($params);
$markets = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';

?>

<div class="admin-header">
    <h2><i data-lucide="trending-up"></i> Prediction Markets</h2>
</div>

<?php if($error): ?>
    <div class="alert alert-danger" style="background:rgba(255,51,102,0.1); color:#ff3366;"><?= $error ?></div>
<?php endif; ?>
<?php if($success): ?>
    <div class="alert alert-success" style="background:rgba(0,255,204,0.1); color:var(--color-primary);"><?= $success ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom: 2rem; background: var(--color-surface); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--color-border);">
    <h3><i class="fas fa-robot"></i> AI Market Creator Agent</h3>
    <p style="color: var(--color-text-muted); margin-bottom: 1rem;">Enter a topic, and the AI Agent will format it into a YES/NO prediction market with dates and oracle sources automatically.</p>
    <form method="POST" style="display:flex; gap:1rem;">
        <input type="hidden" name="action" value="ai_create">
        <input type="text" name="topic" class="form-control" style="flex:1;" placeholder="e.g. Will Somnia Token (SOMI) reach $0.25 in February?" required>
        <button type="submit" class="btn btn-primary" onclick="this.innerHTML='Generating...';">Generate Market</button>
    </form>
</div>

<!-- Search -->
<form method="GET" class="filter-bar" style="margin-bottom:1.5rem;" onsubmit="return false;">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
        class="form-control live-search-input" style="max-width:320px;"
        placeholder="Search prediction markets...">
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
                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll_prediction_markets" onclick="toggleSelectAll_prediction_markets(this)"></th>
                <th style="width: 50px; text-align: center;">ID</th>
                <th>Question</th>
                <th>Oracle Source</th>
                <th>Dates</th>
                <th>Prices (YES/NO)</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($markets as $m): ?>
                <tr>
                    <td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="<?= $m['id'] ?>" class="chk_prediction_markets"></td>
                    <td style="text-align: center;"><?= $m['id'] ?></td>
                    <td style="font-weight:bold;"><?= htmlspecialchars($m['title']) ?></td>
                    <td style="color:var(--color-text-muted); font-size:0.9rem;"><?= htmlspecialchars($m['oracle_source']) ?></td>
                    <td style="font-size:0.9rem;">
                        <span style="color:var(--color-text-muted);">Start: <?= date('M d, H:i', strtotime($m['start_date'])) ?> UTC</span><br>
                        <span style="color:var(--color-text-muted);">End: <?= date('M d, H:i', strtotime($m['end_date'])) ?> UTC</span>
                    </td>
                    <td>
                        <span style="display:inline-block; background:#fff; color:#000; padding:2px 6px; border-radius:4px; border:1px solid #ccc; font-weight:bold;">YES: $<?= number_format($m['yes_price'], 4) ?></span>
                        <span style="display:inline-block; background:#000; color:#fff; padding:2px 6px; border-radius:4px; border:1px solid #444; font-weight:bold;">NO: $<?= number_format($m['no_price'], 4) ?></span>
                        <div style="font-size:0.8rem; color:var(--color-text-muted); margin-top:4px;">Vol: $<?= number_format($m['total_volume'], 2) ?></div>
                    </td>
                    <td>
                        <span style="font-size:0.8rem; font-weight:bold; color: <?= $m['status'] === 'active' ? '#00ff00' : ($m['status'] === 'resolved' ? '#888' : '#ffcc00') ?>; text-transform:uppercase;">
                            <?= htmlspecialchars($m['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="markets.php?delete=<?= $m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this prediction market?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if(empty($markets)): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--color-text-muted);">No prediction markets created yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</form>
<script>
function toggleSelectAll_prediction_markets(source) {
    let checkboxes = document.querySelectorAll('.chk_prediction_markets');
    for(let i=0, n=checkboxes.length;i<n;i++) {
        checkboxes[i].checked = source.checked;
    }
}
</script>


<?php require_once 'includes/footer.php'; ?>

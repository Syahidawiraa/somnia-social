<?php
require_once 'includes/header.php';

$counts = [];
$counts['users']    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$counts['posts']    = $pdo->query("SELECT COUNT(*) FROM community_feed")->fetchColumn();
$counts['comments'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$counts['reports']  = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
$counts['news']     = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
$counts['events']   = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

$recent_reports = $pdo->query("
    SELECT r.*, u.username AS reporter_name
    FROM reports r
    LEFT JOIN users u ON u.id = r.reporter_id
    ORDER BY r.created_at DESC
    LIMIT 6
")->fetchAll();

$recent_users = $pdo->query("
    SELECT id, username, email, avatar
    FROM users
    ORDER BY id DESC
    LIMIT 6
")->fetchAll();
?>

<div class="admin-header">
    <div>
        <h2>Dashboard Overview</h2>
        <p style="margin:0.2rem 0 0; font-size:0.82rem; color:rgba(255,255,255,0.3); font-weight:400;">
            <?= date('l, F j Y') ?> &nbsp;·&nbsp; <?= date('H:i') ?>
        </p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <a href="add.php" class="btn btn-primary btn-sm">+ Add News</a>
        <a href="add_feed.php" class="btn btn-outline btn-sm">+ Post</a>
        <a href="add_event.php" class="btn btn-outline btn-sm">+ Event</a>
    </div>
</div>

<!-- Stat Cards -->
<div class="stat-grid">
    <a href="users.php" class="stat-card" style="text-decoration:none;">
        <i data-lucide="users" class="stat-card-icon"></i>
        <span class="stat-value"><?= number_format($counts['users']) ?></span>
        <span class="stat-label">Total Users</span>
    </a>
    <a href="community.php" class="stat-card accent" style="text-decoration:none;">
        <i data-lucide="message-square" class="stat-card-icon"></i>
        <span class="stat-value"><?= number_format($counts['posts']) ?></span>
        <span class="stat-label">Community Posts</span>
    </a>
    <a href="comments.php" class="stat-card" style="text-decoration:none;">
        <i data-lucide="message-circle" class="stat-card-icon"></i>
        <span class="stat-value"><?= number_format($counts['comments']) ?></span>
        <span class="stat-label">Comments</span>
    </a>
    <a href="reports.php" class="stat-card <?= $counts['reports'] > 0 ? 'danger' : '' ?>" style="text-decoration:none;">
        <i data-lucide="flag" class="stat-card-icon"></i>
        <span class="stat-value"><?= number_format($counts['reports']) ?></span>
        <span class="stat-label">Open Reports</span>
    </a>
    <a href="news.php" class="stat-card" style="text-decoration:none;">
        <i data-lucide="newspaper" class="stat-card-icon"></i>
        <span class="stat-value"><?= number_format($counts['news']) ?></span>
        <span class="stat-label">News Articles</span>
    </a>
    <a href="events.php" class="stat-card" style="text-decoration:none;">
        <i data-lucide="calendar-check" class="stat-card-icon"></i>
        <span class="stat-value"><?= number_format($counts['events']) ?></span>
        <span class="stat-label">Events</span>
    </a>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top:0.5rem;">

    <!-- Recent Reports -->
    <div class="panel">
        <div class="panel-header">
            <h3>Recent Reports</h3>
            <a href="reports.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <?php if (count($recent_reports) === 0): ?>
            <div class="panel-body" style="color:rgba(255,255,255,0.35); font-size:0.88rem; padding:2rem; text-align:center;">
                No reports yet — community is clean.
            </div>
        <?php else: ?>
        <div class="table-responsive" style="border:none; border-radius:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reporter</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_reports as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['reporter_name'] ?? 'Unknown') ?></td>
                        <td><span class="badge <?= $r['entity_type'] === 'comment' ? 'badge-yellow' : 'badge-gray' ?>"><?= ucfirst($r['entity_type']) ?></span></td>
                        <td style="font-size:0.82rem; color:rgba(255,255,255,0.45);"><?= htmlspecialchars($r['category']) ?></td>
                        <td style="font-size:0.78rem; color:rgba(255,255,255,0.35);"><?= date('M d', strtotime($r['created_at'])) ?></td>
                        <td>
                            <a href="reports.php" class="btn btn-sm btn-danger">Review</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recent Users -->
    <div class="panel">
        <div class="panel-header">
            <h3>New Members</h3>
            <a href="users.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <div class="table-responsive" style="border:none; border-radius:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $u): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <?php if ($u['avatar']): ?>
                                    <img src="../uploads/<?= htmlspecialchars($u['avatar']) ?>" class="user-avatar">
                                <?php else: ?>
                                    <div class="user-avatar-placeholder"><?= strtoupper(substr($u['username'], 0, 1)) ?></div>
                                <?php endif; ?>
                                <div class="user-info">
                                    <strong><?= htmlspecialchars($u['username']) ?></strong>
                                    <small>#<?= $u['id'] ?></small>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:0.82rem; color:rgba(255,255,255,0.4);"><?= htmlspecialchars($u['email'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>

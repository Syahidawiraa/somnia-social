<?php
require_once 'config/db.php';

$category = isset($_GET['cat']) ? $_GET['cat'] : null;
$search = isset($_GET['q']) ? $_GET['q'] : '';

$query = "SELECT * FROM ecosystem_projects WHERE 1=1";
$params = [];

if ($category) {
    $query .= " AND category = :category";
    $params[':category'] = $category;
}

if ($search) {
    $query .= " AND (title LIKE :search1 OR description LIKE :search2 OR category LIKE :search3)";
    $params[':search1'] = $search . "%";
    $params[':search2'] = $search . "%";
    $params[':search3'] = $search . "%";
}

$query .= " ORDER BY title ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem; position:relative;">
    <div class="eco-hero-bg"></div>
    
    <div class="eco-header">
        <h1 class="eco-title">Ecosystem Directory</h1>
        <p class="eco-subtitle">
            Explore the infinite infrastructure. Discover decentralized applications, games, and protocols building on the Somnia high-performance network.
        </p>
    </div>

    <div class="eco-toolbar">
        <form method="GET" action="ecosystem.php" class="eco-search" onsubmit="return false;">
            <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            <input type="text" name="q" class="live-search-input" value="<?= htmlspecialchars($search) ?>" placeholder="Search projects, categories, or cont">
            <?php if ($category): ?>
                <input type="hidden" name="cat" value="<?= htmlspecialchars($category) ?>">
            <?php endif; ?>
        </form>
        <div class="eco-filters">
            <a href="ecosystem.php" class="<?= !$category ? 'active' : '' ?>">ALL</a>
            <a href="ecosystem.php?cat=Gaming" class="<?= $category=='Gaming' ? 'active' : '' ?>">GAMING</a>
            <a href="ecosystem.php?cat=AI" class="<?= $category=='AI' ? 'active' : '' ?>">AI</a>
            <a href="ecosystem.php?cat=DeFi" class="<?= $category=='DeFi' ? 'active' : '' ?>">DEFI</a>
            <a href="ecosystem.php?cat=NFT" class="<?= $category=='NFT' ? 'active' : '' ?>">NFT</a>
            <a href="ecosystem.php?cat=Wallet" class="<?= $category=='Wallet' ? 'active' : '' ?>">WALLET</a>
        </div>
    </div>

    <div class="eco-grid">
        <?php if (count($projects) > 0): ?>
            <?php foreach ($projects as $project): ?>
                <?php
                    $status_class = 'coming';
                    if ($project['status'] == 'Live') $status_class = 'live';
                    if ($project['status'] == 'Testnet') $status_class = 'testnet';
                ?>
                <a href="<?= htmlspecialchars($project['url']) ?>" target="_blank" class="eco-card">
                    <div class="eco-card-img-wrapper">
                        <div class="eco-status-badge <?= $status_class ?>">
                            <div class="eco-status-dot"></div>
                            <?= htmlspecialchars($project['status']) ?>
                        </div>
                        <?php if ($project['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($project['image']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" class="eco-card-img">
                        <?php else: ?>
                            <div class="eco-card-img" style="display:flex;align-items:center;justify-content:center;color:#333;font-size:3rem;font-weight:bold;background:#111;">{s}</div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info">
                        <div class="eco-card-header">
                            <h3 class="eco-card-title"><?= htmlspecialchars($project['title']) ?></h3>
                            <span class="eco-card-cat"><?= htmlspecialchars($project['category']) ?></span>
                        </div>
                        <p class="eco-card-desc"><?= htmlspecialchars($project['description']) ?></p>
                        
                        <div class="eco-card-metrics">
                            <div class="eco-metric">
                                <span class="eco-metric-label"><?= htmlspecialchars($project['metric_1_label'] ?? 'TVL') ?></span>
                                <span class="eco-metric-val"><?= htmlspecialchars($project['metric_1_value'] ?? '--') ?></span>
                            </div>
                            <div class="eco-metric">
                                <span class="eco-metric-label"><?= htmlspecialchars($project['metric_2_label'] ?? '24H VOL') ?></span>
                                <span class="eco-metric-val"><?= htmlspecialchars($project['metric_2_value'] ?? '--') ?></span>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center; grid-column:1/-1; color:#666;">No projects found.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

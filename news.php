<?php
require_once 'config/db.php';

$category = isset($_GET['cat']) ? $_GET['cat'] : null;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Count total records
$countQuery = "SELECT COUNT(*) FROM news WHERE 1=1";
$countParams = [];
if ($category) {
    $countQuery .= " AND category = :category";
    $countParams[':category'] = $category;
}
if ($search) {
    $countQuery .= " AND (title LIKE :search1 OR content LIKE :search2 OR category LIKE :search3)";
    $countParams[':search1'] = $search . "%";
    $countParams[':search2'] = $search . "%";
    $countParams[':search3'] = $search . "%";
}
$stmtCount = $pdo->prepare($countQuery);
$stmtCount->execute($countParams);
$total_records = $stmtCount->fetchColumn();
$total_pages = ceil($total_records / $limit);

$query = "SELECT * FROM news WHERE 1=1";
$params = [];
if ($category) {
    $query .= " AND category = :category";
    $params[':category'] = $category;
}
if ($search) {
    $query .= " AND (title LIKE :search1 OR content LIKE :search2 OR category LIKE :search3)";
    $params[':search1'] = $search . "%";
    $params[':search2'] = $search . "%";
    $params[':search3'] = $search . "%";
}
$query .= " ORDER BY title ASC LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$news_list = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem; position:relative;">
    <div class="eco-hero-bg"></div>
    
    <div class="eco-header">
        <h1 class="eco-title">Latest News</h1>
        <p class="eco-subtitle">
            Stay up to date with the latest announcements, updates, and developments from the Somnia ecosystem.
        </p>
    </div>

    <div class="eco-toolbar">
        <form method="GET" action="news.php" class="eco-search" onsubmit="return false;">
            <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            <input type="text" name="q" class="live-search-input" value="<?= htmlspecialchars($search) ?>" placeholder="Search news...">
            <?php if ($category): ?>
                <input type="hidden" name="cat" value="<?= htmlspecialchars($category) ?>">
            <?php endif; ?>
        </form>
        <div class="eco-filters">
            <a href="news.php" class="<?= !$category ? 'active' : '' ?>">ALL</a>
            <a href="news.php?cat=Team" class="<?= $category=='Team' ? 'active' : '' ?>">TEAM</a>
            <a href="news.php?cat=Announcements" class="<?= $category=='Announcements' ? 'active' : '' ?>">ANNOUNCEMENTS</a>
            <a href="news.php?cat=Partnership" class="<?= $category=='Partnership' ? 'active' : '' ?>">PARTNERSHIP</a>
            <a href="news.php?cat=Community" class="<?= $category=='Community' ? 'active' : '' ?>">COMMUNITY</a>
            <a href="news.php?cat=Updates" class="<?= $category=='Updates' ? 'active' : '' ?>">UPDATES</a>
        </div>
    </div>

    <div class="eco-grid">
        <?php if (count($news_list) > 0): ?>
            <?php foreach ($news_list as $news): ?>
                <a href="article.php?slug=<?= urlencode($news['slug']) ?>" class="eco-card">
                    <div class="eco-card-img-wrapper" style="height: 200px;">
                        <?php if ($news['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($news['image']) ?>" alt="<?= htmlspecialchars($news['title']) ?>" class="eco-card-img" style="filter:grayscale(0%);">
                        <?php else: ?>
                            <div class="eco-card-img" style="display:flex;align-items:center;justify-content:center;color:#333;font-size:3rem;font-weight:bold;background:#111; filter:grayscale(0%);">{s}</div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info" style="display:flex; flex-direction:column; justify-content:space-between; flex:1;">
                        <div>
                            <span class="eco-card-cat" style="display:inline-block; margin-bottom:1rem; border:none; background:rgba(0,255,204,0.1);"><?= htmlspecialchars($news['category']) ?></span>
                            <h3 class="eco-card-title" style="font-size: 1.2rem; line-height:1.4;"><?= htmlspecialchars($news['title']) ?></h3>
                        </div>
                        
                        <div class="eco-card-metrics" style="margin-top: 1.5rem; border-top: 1px solid #222; padding-top: 1rem;">
                            <div class="eco-metric">
                                <span class="eco-metric-label">Published</span>
                                <span class="eco-metric-val" style="color:#888; font-family:var(--font-main); font-size:0.85rem; font-weight:normal;"><?= date('M d, Y', strtotime($news['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:left; grid-column:1/-1; color:#666;">No news yet. 404 News Not Found.</p>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div style="display:flex; justify-content:center; gap:0.5rem; margin-top:3rem; position:relative; z-index:1;">
            <?php
                $catParam = $category ? '&cat=' . urlencode($category) : '';
                if ($search) $catParam .= '&q=' . urlencode($search);
                
                // Prev Button
                if ($page > 1) {
                    echo '<a href="?page=' . ($page - 1) . $catParam . '" style="padding:0.5rem 1rem; border:1px solid var(--color-border); border-radius:4px; color:var(--color-text); text-decoration:none; background:var(--color-surface);">&laquo; Prev</a>';
                }

                // Page numbers
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                if ($start_page > 1) {
                    echo '<a href="?page=1' . $catParam . '" style="padding:0.5rem 1rem; border:1px solid var(--color-border); border-radius:4px; text-decoration:none; background:var(--color-surface); color:var(--color-text);">1</a>';
                    if ($start_page > 2) echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
                }

                for ($i = $start_page; $i <= $end_page; $i++) {
                    $activeStyle = ($i == $page) ? 'background:var(--color-primary); color:#000; border-color:var(--color-primary); font-weight:bold;' : 'background:var(--color-surface); color:var(--color-text); border-color:var(--color-border);';
                    echo '<a href="?page=' . $i . $catParam . '" style="padding:0.5rem 1rem; border:1px solid; border-radius:4px; text-decoration:none; ' . $activeStyle . '">' . $i . '</a>';
                }

                if ($end_page < $total_pages) {
                    if ($end_page < $total_pages - 1) echo '<span style="color:var(--color-text-muted); padding: 0.5rem; display:flex; align-items:center;">...</span>';
                    echo '<a href="?page=' . $total_pages . $catParam . '" style="padding:0.5rem 1rem; border:1px solid var(--color-border); border-radius:4px; text-decoration:none; background:var(--color-surface); color:var(--color-text);">' . $total_pages . '</a>';
                }

                // Next Button
                if ($page < $total_pages) {
                    echo '<a href="?page=' . ($page + 1) . $catParam . '" style="padding:0.5rem 1rem; border:1px solid var(--color-border); border-radius:4px; color:var(--color-text); text-decoration:none; background:var(--color-surface);">Next &raquo;</a>';
                }
            ?>
        </div>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>

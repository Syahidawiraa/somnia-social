<?php
require_once 'config/db.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['cat']) ? trim($_GET['cat']) : '';

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$query_count = "SELECT COUNT(*) FROM events WHERE 1=1";
$query = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($search) {
    $query_count .= " AND title LIKE :search";
    $query .= " AND title LIKE :search";
    $params[':search'] = $search . "%";
}

if ($category) {
    $query_count .= " AND type = :category";
    $query .= " AND type = :category";
    $params[':category'] = $category;
}

$count_stmt = $pdo->prepare($query_count);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Sort by status ('Active' before 'Ended') then start date
$query .= " ORDER BY title ASC LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$events = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<?php
$active_events = [];
$ended_events = [];
foreach ($events as $e) {
    if ($e['status'] === 'Ended') {
        $ended_events[] = $e;
    } else {
        $active_events[] = $e;
    }
}
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem; position:relative;">
    <div class="eco-hero-bg"></div>
    
    <div class="eco-header">
        <h1 class="eco-title">Events & Quests</h1>
        <p class="eco-subtitle">
            Participate in campaigns, earn rewards, and level up in the Somnia ecosystem.
        </p>
    </div>

    <div class="eco-toolbar">
        <form method="GET" action="events.php" class="eco-search" style="position:relative; overflow:visible;" onsubmit="return false;">
            <svg viewBox="0 0 24 24" style="z-index:2;"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            <input type="text" id="eventSearchInput" name="q" class="live-search-input" value="<?= htmlspecialchars($search) ?>" placeholder="Search campaigns..." autocomplete="off" style="position:relative; z-index:2;">
            <?php if ($category): ?>
                <input type="hidden" id="eventSearchCat" name="cat" value="<?= htmlspecialchars($category) ?>">
            <?php endif; ?>
            
            <!-- Dropdown Hasil Live Search -->
            <div id="eventSearchResults" style="display:none; position:absolute; top:110%; left:0; width:100%; background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; max-height:300px; overflow-y:auto; z-index:100; box-shadow:0 8px 16px rgba(0,0,0,0.5);"></div>
        </form>
        <div class="eco-filters">
            <a href="events.php" class="<?= !$category ? 'active' : '' ?>">ALL</a>
            <a href="events.php?cat=Quest<?= $search ? '&q='.urlencode($search) : '' ?>" class="<?= $category=='Quest' ? 'active' : '' ?>">QUEST</a>
            <a href="events.php?cat=AMA<?= $search ? '&q='.urlencode($search) : '' ?>" class="<?= $category=='AMA' ? 'active' : '' ?>">AMA</a>
            <a href="events.php?cat=Tournament<?= $search ? '&q='.urlencode($search) : '' ?>" class="<?= $category=='Tournament' ? 'active' : '' ?>">TOURNAMENT</a>
            <a href="events.php?cat=Game+Night<?= $search ? '&q='.urlencode($search) : '' ?>" class="<?= $category=='Game Night' ? 'active' : '' ?>">GAME NIGHT</a>
            <a href="events.php?cat=Prediction<?= $search ? '&q='.urlencode($search) : '' ?>" class="<?= $category=='Prediction' ? 'active' : '' ?>">PREDICTION</a>
        </div>
    </div>

    <!-- Active Campaigns -->
    <h2 class="page-section-title" style="margin-top: 2rem; margin-bottom: 2rem; position:relative; z-index:1;">Active Campaigns</h2>
    <div class="eco-grid" style="margin-bottom: 4rem;">
        <?php if (count($active_events) > 0): ?>
            <?php foreach ($active_events as $event): ?>
                <a href="event_detail.php?id=<?= $event['id'] ?>" class="eco-card">
                    <div class="eco-card-img-wrapper">
                        <div class="eco-status-badge live">
                            <div class="eco-status-dot"></div>
                            UPCOMING/LIVE
                        </div>
                        <?php if ($event['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($event['image']) ?>" class="eco-card-img">
                        <?php else: ?>
                            <div class="eco-card-img" style="display:flex;align-items:center;justify-content:center;color:#333;font-size:3rem;font-weight:bold;background:#111;">EVENT</div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info">
                        <div class="eco-card-header">
                            <h3 class="eco-card-title"><?= htmlspecialchars($event['title']) ?></h3>
                            <span class="eco-card-cat"><?= htmlspecialchars($event['type']) ?></span>
                        </div>
                        <p class="eco-card-desc" style="color:var(--color-primary); font-weight:bold;">Reward: <?= htmlspecialchars($event['reward']) ?></p>
                        
                        <?php
                            $now = time();
                            $start_time = strtotime($event['start_date']);
                            $end_time = $event['end_date'] ? strtotime($event['end_date']) : null;
                            
                            $label = "";
                            $target_date = "";
                            $is_countdown = true;

                            if ($now < $start_time) {
                                $label = "Starts In";
                                $target_date = date('Y-m-d\TH:i:s', $start_time);
                            } else {
                                if ($end_time && $now < $end_time) {
                                    $label = "Ends In";
                                    $target_date = date('Y-m-d\TH:i:s', $end_time);
                                } elseif (!$end_time) {
                                    $label = "Status";
                                    $target_date = "ONGOING";
                                    $is_countdown = false;
                                } else {
                                    $label = "Status";
                                    $target_date = "ENDED";
                                    $is_countdown = false;
                                }
                            }
                        ?>
                        <div class="eco-card-metrics" style="flex-direction:column; border-top:none; padding-top:0;">
                            <div style="background: rgba(255,255,255,0.05); padding: 1rem; border-radius: 4px; text-align: center; width: 100%;">
                                <div style="font-size: 0.7rem; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 0.5rem; letter-spacing:1px;"><?= $label ?></div>
                                <?php if($is_countdown): ?>
                                    <div class="countdown" data-date="<?= $target_date ?>" style="font-family: monospace; font-weight: bold; font-size: 1.2rem; color: #fff;">
                                        --:--:--:--
                                    </div>
                                <?php else: ?>
                                    <div style="font-family: monospace; font-weight: bold; font-size: 1.2rem; color: #00ffcc;">
                                        <?= $target_date ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:left; grid-column:1/-1; color:#666;">No active campaigns right now.</p>
        <?php endif; ?>
    </div>

    <!-- Ended Campaigns -->
    <h2 class="page-section-title" style="margin-bottom: 2rem; position:relative; z-index:1;">Ended Campaigns</h2>
    <div class="eco-grid">
        <?php if (count($ended_events) > 0): ?>
            <?php foreach ($ended_events as $event): ?>
                <a href="event_detail.php?id=<?= $event['id'] ?>" class="eco-card" style="opacity: 0.6;">
                    <div class="eco-card-img-wrapper">
                        <div class="eco-status-badge coming">
                            <div class="eco-status-dot"></div>
                            ENDED
                        </div>
                        <?php if ($event['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($event['image']) ?>" class="eco-card-img">
                        <?php else: ?>
                            <div class="eco-card-img" style="display:flex;align-items:center;justify-content:center;color:#333;font-size:3rem;font-weight:bold;background:#111;">EVENT</div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info">
                        <div class="eco-card-header">
                            <h3 class="eco-card-title"><?= htmlspecialchars($event['title']) ?></h3>
                            <span class="eco-card-cat" style="color:#666; border-color:#333;"><?= htmlspecialchars($event['type']) ?></span>
                        </div>
                        <p class="eco-card-desc">Reward: <?= htmlspecialchars($event['reward']) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:left; grid-column:1/-1; color:#666;">No ended campaigns.</p>
        <?php endif; ?>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <?php $catParam = $category ? '&cat=' . urlencode($category) : ''; ?>
    <?php $qParam = $search ? '&q=' . urlencode($search) : ''; ?>
    <div style="display:flex; justify-content:center; gap:0.5rem; margin-top: 3rem;">
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        if ($start_page > 1) {
            ?><a href="events.php?page=1<?= $catParam ?><?= $qParam ?>" class="btn" style="background:rgba(255,255,255,0.05); color:var(--color-text); border:1px solid var(--color-border); padding: 0.5rem 1rem; border-radius:4px; text-decoration:none;">1</a><?php
            if ($start_page > 2) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
        }
        for($i=$start_page; $i<=$end_page; $i++): 
        ?>
            <a href="events.php?page=<?= $i ?><?= $catParam ?><?= $qParam ?>" class="btn" style="<?= ($i == $page) ? 'background:var(--color-primary); color:#000; border:1px solid var(--color-primary);' : 'background:rgba(255,255,255,0.05); color:var(--color-text); border:1px solid var(--color-border);' ?> padding: 0.5rem 1rem; border-radius:4px; text-decoration:none; font-weight:bold;">
                <?= $i ?>
            </a>
        <?php 
        endfor; 
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) echo '<span style="color:var(--color-text-muted); padding: 0.5rem;">...</span>';
            ?><a href="events.php?page=<?= $total_pages ?><?= $catParam ?><?= $qParam ?>" class="btn" style="background:rgba(255,255,255,0.05); color:var(--color-text); border:1px solid var(--color-border); padding: 0.5rem 1rem; border-radius:4px; text-decoration:none;"><?= $total_pages ?></a><?php
        }
        ?>
    </div>
    <?php endif; ?>

</div>

<script>
// Simple Countdown Script
document.querySelectorAll('.countdown').forEach(function(el) {
    var targetDate = new Date(el.getAttribute('data-date')).getTime();
    
    var interval = setInterval(function() {
        var now = new Date().getTime();
        var distance = targetDate - now;
        
        if (distance < 0) {
            clearInterval(interval);
            el.innerHTML = "TIME'S UP";
            return;
        }
        
        var days = Math.floor(distance / (1000 * 60 * 60 * 24));
        var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        el.innerHTML = days + "d " + hours + "h " + minutes + "m " + seconds + "s";
    }, 1000);
});


</script>

<?php require_once 'includes/footer.php'; ?>

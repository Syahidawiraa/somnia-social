<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'config/db.php';

// Fetch Hub Stats
$stats = [];
$stats['projects'] = $pdo->query("SELECT COUNT(*) FROM ecosystem_projects")->fetchColumn();
$stats['news'] = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
$stats['events'] = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$stats['creators'] = $pdo->query("SELECT COUNT(*) FROM creators")->fetchColumn();

// Fetch 3 Latest News
$stmt = $pdo->query("SELECT * FROM news ORDER BY is_featured DESC, created_at DESC LIMIT 3");
$news_list = $stmt->fetchAll();

// Fetch 3 Ecosystem Projects
$stmt = $pdo->query("SELECT * FROM ecosystem_projects ORDER BY is_featured DESC, created_at DESC LIMIT 3");
$projects = $stmt->fetchAll();

// Fetch 3 Upcoming Events
$stmt = $pdo->query("SELECT * FROM events ORDER BY is_featured DESC, start_date DESC LIMIT 3");
$events = $stmt->fetchAll();

// Fetch 3 Community Feeds
$stmt = $pdo->query("SELECT * FROM community_feed ORDER BY is_featured DESC, created_at DESC LIMIT 3");
$feeds = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<section class="hero page-hero" style="position:relative; z-index:1; padding-bottom: 3rem;">
    <div class="eco-hero-bg"></div>
    <div class="container hero-content" style="position:relative; z-index:2; padding-top: 3rem;">
        <h1 class="hero-title page-title" style="font-size: 3rem; letter-spacing: -1.5px; margin-bottom: 2rem; text-align: left;">
            <span>MARKET</span>
            <span style="color: var(--color-primary);">REALTIME</span>
        </h1>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; width: 100%;">
            
            <!-- BTC Chart -->
            <div onclick="window.location.href='coin_detail.php?symbol=BINANCE:BTCUSDT&name=BTC'" style="display: flex; flex-direction: column; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; padding: 1rem; height: 400px; cursor: pointer; position: relative; transition: border-color 0.2s;" onmouseover="this.style.borderColor='var(--color-primary)'" onmouseout="this.style.borderColor='var(--color-border)'">
                <div style="display: flex; align-items: center; gap: 0.8rem; margin-bottom: 1rem; font-weight: bold; font-size: 1.2rem; position: relative; z-index: 11;">
                    <img src="https://cryptologos.cc/logos/bitcoin-btc-logo.svg?v=025" width="24" height="24" alt="BTC"> 
                    <span>BTC / USDT</span>
                </div>
                <div class="tradingview-widget-container" style="flex: 1; width: 100%; position:relative;">
                    <div style="position:absolute; top:0; left:0; width:100%; height:100%; z-index:10;"></div>
                    <div id="tv_btc" style="height: 100%; width: 100%;"></div>
                </div>
            </div>

            <!-- ETH Chart -->
            <div onclick="window.location.href='coin_detail.php?symbol=BINANCE:ETHUSDT&name=ETH'" style="display: flex; flex-direction: column; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; padding: 1rem; height: 400px; cursor: pointer; position: relative; transition: border-color 0.2s;" onmouseover="this.style.borderColor='var(--color-primary)'" onmouseout="this.style.borderColor='var(--color-border)'">
                <div style="display: flex; align-items: center; gap: 0.8rem; margin-bottom: 1rem; font-weight: bold; font-size: 1.2rem; position: relative; z-index: 11;">
                    <img src="https://cryptologos.cc/logos/ethereum-eth-logo.svg?v=025" width="24" height="24" alt="ETH"> 
                    <span>ETH / USDT</span>
                </div>
                <div class="tradingview-widget-container" style="flex: 1; width: 100%; position:relative;">
                    <div style="position:absolute; top:0; left:0; width:100%; height:100%; z-index:10;"></div>
                    <div id="tv_eth" style="height: 100%; width: 100%;"></div>
                </div>
            </div>

            <!-- SOMI Placeholder Chart -->
            <div onclick="window.location.href='coin_detail.php?symbol=MEXC:SOMIUSDT&name=SOMI'" style="display: flex; flex-direction: column; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; padding: 1rem; height: 400px; cursor: pointer; position: relative; transition: border-color 0.2s;" onmouseover="this.style.borderColor='var(--color-primary)'" onmouseout="this.style.borderColor='var(--color-border)'">
                <div style="display: flex; align-items: center; gap: 0.8rem; margin-bottom: 1rem; font-weight: bold; font-size: 1.2rem; position: relative; z-index: 11;">
                    <div style="width: 24px; height: 24px; background: var(--color-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #000; font-size: 12px; font-weight: 900;">S</div> 
                    <span>SOMI / USDT</span>
                </div>
                <div class="tradingview-widget-container" style="flex: 1; width: 100%; position:relative;">
                    <div style="position:absolute; top:0; left:0; width:100%; height:100%; z-index:10;"></div>
                    <div id="tv_somi" style="height: 100%; width: 100%;"></div>
                </div>
            </div>

        </div>

        <script type="text/javascript">
            function initMarketCharts() {
                if (typeof TradingView === 'undefined') {
                    setTimeout(initMarketCharts, 100);
                    return;
                }
                
                const commonConfig = {
                    "autosize": true,
                    "interval": "15",
                    "timezone": "Etc/UTC",
                    "theme": "dark",
                    "style": "1",
                    "locale": "en",
                    "enable_publishing": false,
                    "backgroundColor": "rgba(0, 0, 0, 0)",
                    "gridColor": "rgba(255, 255, 255, 0.05)",
                    "hide_top_toolbar": true,
                    "hide_legend": true,
                    "save_image": false
                };

                if (document.getElementById('tv_btc')) {
                    new TradingView.widget(Object.assign({}, commonConfig, {
                        "symbol": "BINANCE:BTCUSDT",
                        "container_id": "tv_btc"
                    }));
                }

                if (document.getElementById('tv_eth')) {
                    new TradingView.widget(Object.assign({}, commonConfig, {
                        "symbol": "BINANCE:ETHUSDT",
                        "container_id": "tv_eth"
                    }));
                }

                if (document.getElementById('tv_somi')) {
                    new TradingView.widget(Object.assign({}, commonConfig, {
                        "symbol": "MEXC:SOMIUSDT",
                        "container_id": "tv_somi"
                    }));
                }
            }
            
            // Execute on load and Swup navigation
            initMarketCharts();
        </script>

    </div>
</section>


<!-- Ecosystem Section -->
<div class="container" style="padding-top: 6rem; position:relative; z-index:2;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
        <h2 class="page-section-title" style="margin:0;">Trending in Ecosystem</h2>
        <a href="ecosystem.php" class="btn btn-outline" style="font-size:0.8rem; padding: 0.5rem 1rem;">View All</a>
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
            <p style="text-align:left; grid-column:1/-1; color:#666;">Ecosystem data is populating...</p>
        <?php endif; ?>
    </div>
</div>

<!-- News Section -->
<div class="container" style="padding-top:6rem; position:relative; z-index:2;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
        <h2 class="page-section-title" style="margin:0;">Latest News</h2>
        <a href="news.php" class="btn btn-outline" style="font-size:0.8rem; padding: 0.5rem 1rem;">Read All</a>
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
            <p style="text-align:left; grid-column:1/-1; color:#666;">No news updates yet.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Events Section -->
<div class="container" style="padding-top:6rem; position:relative; z-index:2;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
        <h2 class="page-section-title" style="margin:0;">Upcoming Events</h2>
        <a href="events.php" class="btn btn-outline" style="font-size:0.8rem; padding: 0.5rem 1rem;">View All</a>
    </div>
    <div class="eco-grid">
        <?php if (count($events) > 0): ?>
            <?php foreach ($events as $event): ?>
                <?php
                    $is_ended = ($event['status'] == 'Ended');
                ?>
                <a href="<?= $is_ended ? 'event_detail.php?id='.$event['id'] : htmlspecialchars($event['url']) ?>" <?= $is_ended ? '' : 'target="_blank"' ?> class="eco-card <?= $is_ended ? 'ended-event' : '' ?>">
                    <div class="eco-card-img-wrapper" style="height: 180px;">
                        <?php if ($is_ended): ?>
                            <div class="eco-status-badge ended" style="background: rgba(255, 51, 51, 0.2); color: #ff3333; border: 1px solid #ff3333; top: 1rem; left: 1rem;">
                                ENDED
                            </div>
                        <?php endif; ?>
                        <?php if ($event['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($event['image']) ?>" alt="<?= htmlspecialchars($event['title']) ?>" class="eco-card-img" style="filter: grayscale(<?= $is_ended ? '100%' : '0%' ?>);">
                        <?php else: ?>
                            <div class="eco-card-img" style="display:flex;align-items:center;justify-content:center;color:#333;font-size:3rem;font-weight:bold;background:#111;">{e}</div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info">
                        <div class="eco-card-header">
                            <h3 class="eco-card-title"><?= htmlspecialchars($event['title']) ?></h3>
                            <span class="eco-card-cat" style="color:var(--color-primary); border-color:rgba(0,255,204,0.3);"><?= htmlspecialchars($event['type']) ?></span>
                        </div>
                        <p class="eco-card-desc"><?= htmlspecialchars($event['description']) ?></p>
                        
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
            <p style="text-align:left; grid-column:1/-1; color:#666;">No upcoming events at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Community Section -->
<div class="container" style="padding-top:6rem; padding-bottom:6rem; position:relative; z-index:2;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
        <h2 class="page-section-title" style="margin:0;">Community Feed</h2>
        <a href="community.php" class="btn btn-outline" style="font-size:0.8rem; padding: 0.5rem 1rem;">Join Community</a>
    </div>
    <div class="eco-grid">
        <?php if (count($feeds) > 0): ?>
            <?php foreach ($feeds as $feed): ?>
                <div class="eco-card" style="padding:0; display:flex; flex-direction:column; justify-content:space-between; text-decoration:none; cursor: pointer;" onclick="if(event.target.closest('a') || event.target.closest('button')) return; window.location.href='community_post.php?id=<?= $feed['id'] ?>'">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; padding: 1.5rem 1.5rem 0 1.5rem;">
                        <a href="user.php?username=<?= urlencode($feed['author_handle']) ?>" style="display:flex; gap:1rem; align-items:center; text-decoration:none; color:inherit; position:relative; z-index:2;" onclick="event.stopPropagation();">
                            <div class="feed-avatar" style="width: 48px; height: 48px; font-size:1.2rem; overflow:hidden; display:flex; align-items:center; justify-content:center;">
                                <?php if (!empty($feed['author_avatar'])): ?>
                                    <img src="uploads/<?= htmlspecialchars($feed['author_avatar']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
                                <?php else: ?>
                                    <?= strtoupper(substr($feed['author_name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="feed-author-name" style="font-weight:bold; font-size:1.1rem; color:#fff;"><?= htmlspecialchars($feed['author_name']) ?></div>
                                <div class="feed-author-handle" style="font-size:0.9rem; color:#666;">@<?= htmlspecialchars($feed['author_handle']) ?></div>
                            </div>
                        </a>
                        <div style="display:flex; gap:0.5rem; align-items:center;">
                            <span class="eco-card-cat" style="font-size: 0.7rem; color:var(--color-primary); border: 1px solid rgba(0, 255, 204, 0.2); padding: 0.2rem 0.5rem; border-radius: 4px; text-transform: uppercase;"><?= htmlspecialchars($feed['type']) ?></span>
                        </div>
                    </div>

                    <div style="padding: 1.5rem; color:#ddd; line-height:1.6; flex:1;">
                        <div class="line-clamp-5">
                            <?= nl2br(htmlspecialchars($feed['content'])) ?>
                        </div>
                    </div>

                    <?php if ($feed['image']): ?>
                        <div style="padding: 0 1.5rem 1.5rem 1.5rem;">
                            <img src="uploads/<?= htmlspecialchars($feed['image']) ?>" style="width:100%; border-radius:4px; border:1px solid #222;">
                        </div>
                    <?php endif; ?>

                    <div class="eco-card-metrics" style="padding: 1rem 1.5rem; background:rgba(0,0,0,0.2); margin-top: auto;">
                        <div class="eco-metric">
                            <span class="eco-metric-label">Likes</span>
                            <span class="eco-metric-val" style="color:var(--color-primary);">♥ <?= number_format($feed['likes']) ?></span>
                        </div>
                        <div class="eco-metric" style="align-items:flex-end;">
                            <span class="eco-metric-label">Posted</span>
                            <span class="eco-metric-val" style="color:#888;"><?= date('M d, Y H:i', strtotime($feed['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:left; grid-column:1/-1; color:#666;">No community feed yet.</p>
        <?php endif; ?>
    </div>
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

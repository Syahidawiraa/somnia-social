<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);

if (!headers_sent()) {
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
}

require_once __DIR__ . '/roles.php';

$unread = 0;
$unread_msgs = 0;
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/Notifications.php';
    global $pdo;
    if (!isset($pdo)) { require_once __DIR__ . '/../config/db.php'; }
    $unread = Notifications::getUnreadCount($pdo, $_SESSION['user_id']);
    
    $stmtMsg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmtMsg->execute([$_SESSION['user_id']]);
    $unread_msgs = $stmtMsg->fetchColumn();

    $stmtWallet = $pdo->prepare("SELECT wallet_address, has_seen_tour, username, role FROM users WHERE id = ?");
    $stmtWallet->execute([$_SESSION['user_id']]);
    $user_data = $stmtWallet->fetch();
    
    // If user no longer exists in database (e.g. deleted by admin)
    if (!$user_data) {
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    }
    
    // Redirect admin away from public site to the admin dashboard
    if (strtolower($user_data['username']) === 'admin' || (isset($user_data['role']) && $user_data['role'] === 'admin')) {
        header("Location: admin/index.php");
        exit;
    }
    
    $current_user_wallet = $user_data['wallet_address'] ?? '';
    $has_seen_tour = $user_data['has_seen_tour'] ?? 0;
    
} else {
    $current_user_wallet = '';
    $has_seen_tour = 1;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="view-transition" content="same-origin">
    <title>Somnia Social</title>
    <script>
        const CURRENT_USER_WALLET = <?= json_encode($current_user_wallet) ?>;
        window.requireWallet = function() {
            if (!CURRENT_USER_WALLET || CURRENT_USER_WALLET.trim() === '') {
                if (typeof window.SomniaConfirm === 'function') {
                    window.SomniaConfirm('Please connect and save your Web3 wallet in your Profile menu before making any payments.');
                } else if (typeof customAlert === 'function') {
                    customAlert('Please connect and save your Web3 wallet in your Profile menu before making any payments.');
                } else {
                    alert('Please connect and save your Web3 wallet in your Profile menu before making any payments.');
                }
                return false;
            }
            return true;
        };
    </script>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='25' fill='%23000'/><text y='72' x='50' font-family='sans-serif' font-size='65' font-weight='bold' fill='%23fff' text-anchor='middle'>{s}</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <?= RoleStyles::getStyles() ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/5.7.2/ethers.umd.min.js" type="application/javascript"></script>
    <script type="text/javascript" src="https://s3.tradingview.com/tv.js"></script>
    <script src="assets/js/mentions.js?v=<?= time() ?>" defer></script>
    <script src="assets/js/ajax_comments.js?v=<?= time() ?>" defer></script>
    <script src="assets/js/realtime.js?v=<?= time() ?>" defer></script>
    <script src="assets/js/alerts.js?v=<?= time() ?>"></script>
    <script src="assets/js/form_validation.js?v=<?= time() ?>" defer></script>
    <script src="assets/js/live_search.js?v=<?= time() ?>" defer></script>
</head>
<body class="antialiased <?= (isset($hide_navbar) && $hide_navbar) ? 'no-navbar' : '' ?>">
    <?php if (!isset($hide_navbar) || !$hide_navbar): ?>
    <header class="navbar">
        <div class="navbar-container" style="padding: 0 1rem; width: 100%; height: 100%; display: flex; flex-direction: column;">
            <a href="index.php" class="brand-logo" style="margin-bottom: 2.5rem; flex-shrink:0;">
                <span class="logo-icon">{s}</span>
                <span class="logo-text">somnia social</span>
            </a>
            <button class="mobile-toggle" id="mobileToggle" aria-label="Toggle Navigation">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="sidebar-wrapper" id="sidebarWrapper" style="display: flex; flex-direction: column; flex: 1;">
            <ul class="nav-links" style="width:100%; gap: 0.5rem; flex-shrink: 0;">
                <li>
                    <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                        Home
                    </a>
                </li>
                <li>
                    <a href="ecosystem.php" class="<?= $current_page == 'ecosystem.php' ? 'active' : '' ?>">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                        Ecosystem
                    </a>
                </li>
                <li>
                    <a href="events.php" class="<?= $current_page == 'events.php' ? 'active' : '' ?>">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        Events
                    </a>
                </li>
                <li>
                    <a href="community.php" class="<?= $current_page == 'community.php' ? 'active' : '' ?>">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        Community
                    </a>
                </li>
                <li>
                    <a href="how-it-works.php" class="<?= $current_page == 'how-it-works.php' ? 'active' : '' ?>">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        How it Works
                    </a>
                </li>
                <li>
                    <a href="news.php" class="<?= $current_page == 'news.php' ? 'active' : '' ?>">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h14a2 2 0 0 0 2-2V7.5L14.5 2H6a2 2 0 0 0-2 2v4"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M2 15h10"></path><path d="M2 19h10"></path></svg>
                        News
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id'])): ?>
                <li>
                    <a href="notifications.php" id="nav-notif" class="<?= $current_page == 'notifications.php' ? 'active' : '' ?>" style="position:relative;">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        Notifications
                        <?php if ($unread > 0): ?>
                            <span id="notif-badge" style="background:#1d9bf0; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; font-weight:bold; position:absolute; top:2px; left:20px;"> <?= $unread ?> </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="messages.php" id="nav-msgs" class="<?= $current_page == 'messages.php' ? 'active' : '' ?>" style="position:relative;">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        Messages
                        <?php if ($unread_msgs > 0): ?>
                            <span style="background:#1d9bf0; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; font-weight:bold; position:absolute; top:2px; left:20px;"> <?= $unread_msgs ?> </span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div style="padding: 1rem 0;">
                <button onclick="openComposeModal()" style="width: 100%; border: none; background: #fff; color: #000; border-radius: 9999px; padding: 1rem 0; font-size: 1.15rem; font-weight: 700; cursor: pointer; font-family: var(--font-main); transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                    Post
                </button>
            </div>
            <?php endif; ?>
            <form action="search.php" method="GET" id="navbarSearchForm" style="display:flex; align-items:center; position:relative; width:100%; margin: 1rem 0; flex-shrink: 0;">
                <input type="text" id="navbarSearchInput" name="q" autocomplete="off" placeholder="Search..." style="background:#1a1a1a; border:1px solid #333; color:#fff; padding:0.4rem 0.8rem; border-radius:20px; font-size:0.9rem; outline:none; width:100%;" required>
                <button type="submit" style="background:transparent; border:none; color:#888; position:absolute; right:10px; cursor:pointer; padding:0; display:flex; align-items:center; z-index:2;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>
                <div id="navbarSearchResults" style="position:absolute; top:110%; left:0; width:100%; background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; max-height:300px; overflow-y:auto; z-index:100; display:none; box-shadow:0 8px 16px rgba(0,0,0,0.5);"></div>
            </form>
            <div class="auth-menu" style="display: flex; flex-direction:column; gap: 0.5rem; align-items: flex-start; margin-top:auto; width:100%; flex-shrink: 0;">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="nav-dropdown" style="position:relative; width: 100%;">
                        <?php $total_unread = $unread + $unread_msgs; ?>
                        <?php
                            $user_avatar = null;
                            if (isset($pdo)) {
                                $stmtAvatar = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
                                $stmtAvatar->execute([$_SESSION['user_id']]);
                                $user_avatar = $stmtAvatar->fetchColumn();
                            }
                        ?>
                        <div id="nav-user" class="nav-dropdown-toggle" style="cursor:pointer; display:flex; align-items:center; gap:0.75rem; position:relative; width:100%; padding: 12px; border-radius: 9999px; transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">
                            <div style="position:relative;">
                                <?php if ($user_avatar): ?>
                                    <img src="<?= strpos($user_avatar, 'http') === 0 ? htmlspecialchars($user_avatar) : 'uploads/' . htmlspecialchars($user_avatar) ?>" 
                                         alt="Profile" 
                                         style="width:40px; height:40px; border-radius:50%; object-fit:cover; background:#111;">
                                <?php else: ?>
                                    <div style="width:40px; height:40px; border-radius:50%; background:#222; display:flex; align-items:center; justify-content:center; color:var(--color-primary); font-weight:bold; font-size:1.1rem;">
                                        <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                

                            </div>
                            <div style="display:flex; flex-direction:column; align-items:flex-start; overflow:hidden;">
                                <span style="font-weight:700; font-size:1.05rem; color:var(--color-text); text-overflow:ellipsis; overflow:hidden; white-space:nowrap; max-width:120px; font-family: var(--font-main);">
                                    <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
                                </span>
                                <span style="font-size:0.9rem; color:#71767b;">
                                    @<?= htmlspecialchars($_SESSION['username'] ?? '') ?>
                                </span>
                            </div>
                            <div style="margin-left:auto; color:var(--color-text-muted);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="19" cy="12" r="2"></circle></svg>
                            </div>
                        </div>
                        <div class="nav-dropdown-menu" style="position:absolute; bottom:100%; left:0; margin-bottom:0.5rem; background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; width:200px; display:none; flex-direction:column; box-shadow:0 -8px 16px rgba(0,0,0,0.5); z-index:100; overflow:hidden;">
                            <a href="user.php?username=<?= urlencode($_SESSION['username'] ?? '') ?>" style="padding:0.75rem 1rem; color:var(--color-text); text-decoration:none; border-bottom:1px solid rgba(255,255,255,0.05);">My Profile</a>
                            <a href="#" style="padding:0.75rem 1rem; color:#ef4444; text-decoration:none;" onclick="if(typeof SomniaConfirm !== 'undefined') { SomniaConfirm('Are you sure you want to log out?').then(res => { if(res) window.location.href = 'logout.php'; }); } else { if(confirm('Are you sure you want to log out?')) window.location.href = 'logout.php'; } return false;">Logout</a>
                        </div>
                    </div>
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            const dropdownToggle = document.querySelector('.nav-dropdown-toggle');
                            const dropdownMenu = document.querySelector('.nav-dropdown-menu');
                            if (dropdownToggle && dropdownMenu) {
                                dropdownToggle.addEventListener('click', (e) => {
                                    e.stopPropagation();
                                    const isVisible = dropdownMenu.style.display === 'flex';
                                    dropdownMenu.style.display = isVisible ? 'none' : 'flex';
                                });
                                document.addEventListener('click', (e) => {
                                    if (!dropdownMenu.contains(e.target)) {
                                        dropdownMenu.style.display = 'none';
                                    }
                                });
                                // Add hover effects for items
                                dropdownMenu.querySelectorAll('a').forEach(a => {
                                    a.addEventListener('mouseover', () => a.style.background = 'rgba(255,255,255,0.05)');
                                    a.addEventListener('mouseout', () => a.style.background = 'transparent');
                                });
                            }
                        });
                    </script>
                <?php else: ?>
                    <a href="login.php" style="color:var(--color-text); text-decoration:none;">Login</a>
                    <a href="register.php" style="background:var(--color-primary); color:#000; padding:0.4rem 0.8rem; border-radius:4px; text-decoration:none; font-weight:bold;">Register</a>
                <?php endif; ?>
            </div>
            </div>
        </div>
    </header>
    <?php endif; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const navInput = document.getElementById('navbarSearchInput');
        const navResults = document.getElementById('navbarSearchResults');
        let navSearchTimeout = null;
        
        if (navInput && navResults) {
            navInput.addEventListener('input', function() {
                const val = this.value.trim().toLowerCase();
                
                if (navSearchTimeout) {
                    clearTimeout(navSearchTimeout);
                }
                
                if (!val) {
                    navResults.style.display = 'none';
                    return;
                }
                
                navSearchTimeout = setTimeout(async () => {
                    try {
                        const res = await fetch('api/search_users.php?q=' + encodeURIComponent(val));
                        const data = await res.json();
                        
                        navResults.innerHTML = '';
                        
                        if (data.success && data.results.length > 0) {
                            // Sort so that matches starting with the typed letter appear first
                            data.results.sort((a, b) => {
                                let aStarts = a.username.toLowerCase().startsWith(val) ? 0 : 1;
                                let bStarts = b.username.toLowerCase().startsWith(val) ? 0 : 1;
                                return aStarts - bStarts;
                            });
                            
                            data.results.forEach(match => {
                                const div = document.createElement('a');
                                div.href = 'user.php?username=' + encodeURIComponent(match.username);
                                div.style.padding = '0.75rem 1rem';
                                div.style.textDecoration = 'none';
                                div.style.borderBottom = '1px solid var(--color-border)';
                                div.style.color = 'var(--color-text)';
                                div.style.display = 'flex';
                                div.style.alignItems = 'center';
                                div.style.gap = '0.75rem';
                                
                                const avatarDiv = document.createElement('div');
                                avatarDiv.style.width = '32px';
                                avatarDiv.style.height = '32px';
                                avatarDiv.style.borderRadius = '50%';
                                avatarDiv.style.background = '#333';
                                avatarDiv.style.display = 'flex';
                                avatarDiv.style.alignItems = 'center';
                                avatarDiv.style.justifyContent = 'center';
                                avatarDiv.style.overflow = 'hidden';
                                avatarDiv.style.flexShrink = '0';
                                avatarDiv.style.fontSize = '0.9rem';
                                
                                if (match.avatar) {
                                    const img = document.createElement('img');
                                    // Handle full url or local
                                    img.src = match.avatar.startsWith('http') ? match.avatar : 'uploads/' + match.avatar;
                                    img.style.width = '100%';
                                    img.style.height = '100%';
                                    img.style.objectFit = 'cover';
                                    avatarDiv.appendChild(img);
                                } else {
                                    avatarDiv.textContent = match.username.charAt(0).toUpperCase();
                                }
                                
                                const textDiv = document.createElement('div');
                                textDiv.textContent = match.username;
                                textDiv.style.fontWeight = '500';
                                
                                div.appendChild(avatarDiv);
                                div.appendChild(textDiv);
                                
                                div.addEventListener('mouseover', () => div.style.background = 'rgba(0,255,204,0.1)');
                                div.addEventListener('mouseout', () => div.style.background = 'transparent');
                                
                                navResults.appendChild(div);
                            });
                            navResults.style.display = 'block';
                        } else {
                            navResults.style.display = 'none';
                        }
                    } catch (e) {
                        console.error('Search error', e);
                    }
                }, 300); // 300ms debounce
            });
            
            // Close dropdown if clicked outside
            document.addEventListener('click', function(e) {
                if (e.target !== navInput && e.target !== navResults) {
                    navResults.style.display = 'none';
                }
            });
        }
        
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebarWrapper = document.getElementById('sidebarWrapper');
        if (mobileToggle && sidebarWrapper) {
            mobileToggle.addEventListener('click', () => {
                mobileToggle.classList.toggle('active');
                sidebarWrapper.classList.toggle('active');
            });
        }
    });
    </script>
    
    <main class="content-wrapper">

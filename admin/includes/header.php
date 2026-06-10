<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
if (!isset($_SESSION['admin_id']) && $current_page !== 'login.php') {
    header("Location: login.php");
    exit;
}

$report_count = 0;
if (isset($_SESSION['admin_id'])) {
    try {
        $report_count = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
    } catch (Exception $e) {
        $report_count = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Somnia Social — Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='25' fill='%23000'/><text y='72' x='50' font-family='sans-serif' font-size='65' font-weight='bold' fill='%23fff' text-anchor='middle'>{s}</text></svg>">
    <script src="https://unpkg.com/swup@4"></script>
    <script src="https://unpkg.com/@swup/scripts-plugin@2"></script>
    <script src="../assets/js/realtime.js?v=<?= time() ?>" defer></script>
    <style>
        /* Swup Transition Styles */
        html.is-animating .transition-fade {
            opacity: 0;
            transform: translateY(10px);
        }
        .transition-fade {
            transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out;
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <div>
        <div class="admin-layout">
        <?php if ($current_page !== 'login.php'): ?>
        <aside class="sidebar">
            <a href="index.php" class="logo">
                <span class="logo-icon">{s}</span>
                <div>
                    <span class="logo-label">Somnia</span>
                    <span class="logo-sub">Admin Panel</span>
                </div>
            </a>

            <ul class="sidebar-nav">
                <li><span class="nav-section-title" style="padding-left: 0.8rem;">Dashboard</span></li>
                <li>
                    <a href="index.php" data-pages="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">
                        <i data-lucide="layout-dashboard" class="nav-icon"></i> Overview
                    </a>
                </li>


                <li><hr class="sidebar-divider"></li>
                
                <?php $content_active = in_array($current_page, ['news.php','add.php','edit.php','community.php','add_feed.php','edit_feed.php','projects.php','add_project.php','edit_project.php','events.php','add_event.php','edit_event.php','manage_winners.php','markets.php','creators.php','add_creator.php','edit_creator.php']); ?>
                <li>
                    <details class="nav-group" <?= $content_active ? 'open' : '' ?>>
                        <summary class="nav-section-title">Content <i data-lucide="chevron-down" class="group-icon"></i></summary>
                        <ul class="nav-group-list">
                            <li>
                                <a href="news.php" data-pages="news.php,add.php,edit.php" class="<?= in_array($current_page, ['news.php','add.php','edit.php']) ? 'active' : '' ?>">
                                    <i data-lucide="newspaper" class="nav-icon"></i> News
                                </a>
                            </li>
                            <li>
                                <a href="community.php" data-pages="community.php,add_feed.php,edit_feed.php" class="<?= in_array($current_page, ['community.php','add_feed.php','edit_feed.php']) ? 'active' : '' ?>">
                                    <i data-lucide="message-square" class="nav-icon"></i> Community Posts
                                </a>
                            </li>
                            <li>
                                <a href="projects.php" data-pages="projects.php,add_project.php,edit_project.php" class="<?= in_array($current_page, ['projects.php','add_project.php','edit_project.php']) ? 'active' : '' ?>">
                                    <i data-lucide="rocket" class="nav-icon"></i> Ecosystem Projects
                                </a>
                            </li>
                            <li>
                                <a href="events.php" data-pages="events.php,add_event.php,edit_event.php,manage_winners.php" class="<?= in_array($current_page, ['events.php','add_event.php','edit_event.php','manage_winners.php']) ? 'active' : '' ?>">
                                    <i data-lucide="calendar-check" class="nav-icon"></i> Events & Winners
                                </a>
                            </li>
                            <li>
                                <a href="markets.php" data-pages="markets.php" class="<?= $current_page == 'markets.php' ? 'active' : '' ?>">
                                    <i data-lucide="trending-up" class="nav-icon"></i> Predict Markets
                                </a>
                            </li>
                            <li>
                                <a href="creators.php" data-pages="creators.php,add_creator.php,edit_creator.php" class="<?= in_array($current_page, ['creators.php','add_creator.php','edit_creator.php']) ? 'active' : '' ?>">
                                    <i data-lucide="star" class="nav-icon"></i> Creators
                                </a>
                            </li>
                        </ul>
                    </details>
                </li>

                <li><hr class="sidebar-divider"></li>
                
                <?php $users_active = in_array($current_page, ['users.php','comments.php','reports.php','admins.php']); ?>
                <li>
                    <details class="nav-group" <?= $users_active ? 'open' : '' ?>>
                        <summary class="nav-section-title">Users & Moderation <i data-lucide="chevron-down" class="group-icon"></i></summary>
                        <ul class="nav-group-list">
                            <li>
                                <a href="users.php" data-pages="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">
                                    <i data-lucide="users" class="nav-icon"></i> Users
                                </a>
                            </li>
                            <li>
                                <a href="admins.php" data-pages="admins.php" class="<?= $current_page == 'admins.php' ? 'active' : '' ?>">
                                    <i data-lucide="shield" class="nav-icon"></i> Admin Accounts
                                </a>
                            </li>
                            <li>
                                <a href="comments.php" data-pages="comments.php" class="<?= $current_page == 'comments.php' ? 'active' : '' ?>">
                                    <i data-lucide="message-circle" class="nav-icon"></i> Comments
                                </a>
                            </li>
                            <li>
                                <a href="reports.php" data-pages="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
                                    <i data-lucide="flag" class="nav-icon"></i> Reports
                                    <?php if ($report_count > 0): ?>
                                        <span class="nav-badge"><?= $report_count ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        </ul>
                    </details>
                </li>

                <li><hr class="sidebar-divider"></li>
                

                <li>
                    <a href="../index.php" target="_blank">
                        <i data-lucide="external-link" class="nav-icon"></i> View Website
                    </a>
                </li>
                <li>
                    <a href="logout.php" class="nav-logout" data-no-swup onclick="return confirm('Are you sure you want to log out of the admin panel?');">
                        <i data-lucide="log-out" class="nav-icon"></i> Logout
                    </a>
                </li>
            </ul>
        </aside>
        <?php endif; ?>
        <main id="swup" class="admin-content transition-fade">

<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$response = [
    'status' => 'success',
    'unread_notifications' => 0,
    'unread_messages' => 0,
    'unread_reports' => 0,
    'deleted_posts' => [],
    'deleted_comments' => []
];

$last_check = isset($_GET['last_check']) ? (int)$_GET['last_check'] : time() - 10;
// We subtract a few seconds just in case of slight timing drifts
$last_check_db = date('Y-m-d H:i:s', $last_check);

try {
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        
        // Unread Notifications
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $response['unread_notifications'] = (int)$stmt->fetchColumn();
        
        // Unread Messages
        $stmtMsg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmtMsg->execute([$user_id]);
        $response['unread_messages'] = (int)$stmtMsg->fetchColumn();
    }
    
    if (isset($_SESSION['admin_id'])) {
        // Unread Reports
        $stmtRep = $pdo->query("SELECT COUNT(*) FROM reports");
        $response['unread_reports'] = (int)$stmtRep->fetchColumn();
    }
    
    // Fetch recently deleted posts
    $stmtDp = $pdo->prepare("SELECT id FROM community_feed WHERE deleted_at >= ?");
    $stmtDp->execute([$last_check_db]);
    $response['deleted_posts'] = $stmtDp->fetchAll(PDO::FETCH_COLUMN);
    
    // Fetch recently deleted comments
    $stmtDc = $pdo->prepare("SELECT id FROM comments WHERE deleted_at >= ?");
    $stmtDc->execute([$last_check_db]);
    $response['deleted_comments'] = $stmtDc->fetchAll(PDO::FETCH_COLUMN);

    // Fetch latest post ID (to notify about new posts)
    $stmtLp = $pdo->query("SELECT MAX(id) FROM community_feed WHERE deleted_at IS NULL");
    $response['latest_post_id'] = (int)$stmtLp->fetchColumn();

    $response['timestamp'] = time();

    echo json_encode($response);

    // ---------------------------------------------------------
    // "Poor man's cron": Trigger Agent Somnia Cron every 10s
    // ---------------------------------------------------------
    $cron_file = __DIR__ . '/../cache/last_cron.txt';
    if (!is_dir(dirname($cron_file))) {
        mkdir(dirname($cron_file), 0777, true);
    }
    
    $last_run = file_exists($cron_file) ? (int)file_get_contents($cron_file) : 0;
    if (time() - $last_run > 10) {
        file_put_contents($cron_file, time());
        
        $url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/agent_cron.php";
        
        // Non-blocking request (times out in 100ms)
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 100);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);

        // Also trigger Prediction Market Cron (LP & Oracle Agents)
        $url2 = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/market_cron.php";
        $ch2 = curl_init($url2);
        curl_setopt($ch2, CURLOPT_TIMEOUT_MS, 100);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch2);
        curl_close($ch2);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

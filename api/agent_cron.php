<?php
require_once __DIR__ . '/../config/db.php';

// Agent Somnia cron for automated moderation
// Find reports older than 10 seconds that are still pending
$stmt = $pdo->prepare("SELECT * FROM reports WHERE status = 'pending' AND created_at <= DATE_SUB(NOW(), INTERVAL 10 SECOND)");
$stmt->execute();
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$reports) {
    exit;
}

// Get Agent Somnia ID
$agentStmt = $pdo->prepare("SELECT id FROM users WHERE username = 'Agent Somnia'");
$agentStmt->execute();
$agent = $agentStmt->fetch(PDO::FETCH_ASSOC);
if (!$agent) {
    exit; // Agent not found, cannot proceed
}
$agent_id = $agent['id'];

    $bad_words = [
        'fuck', 'shit', 'bitch', 'cunt', 'nigger', 'nigga', 'faggot', 'whore', 'slut', 'dick', 'pussy', 'asshole', 'motherfucker', 'retard', 'bastard', 'anjing', 'babi', 'bangsat', 'kontol', 'memek', 'ngentot', 'gila', 'tolol', 'bodoh', 'goblok', 'idiot', 'kasar'
    ];

    foreach ($reports as $report) {
        $content = '';
        $author_id = 0;
        $reporter_id = $report['reporter_id'];
        
        // Fetch content
        if ($report['entity_type'] === 'post') {
            $q = $pdo->prepare("SELECT cf.content, u.id as user_id FROM community_feed cf LEFT JOIN users u ON cf.author_name = u.username WHERE cf.id = ?");
            $q->execute([$report['entity_id']]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $content = $row['content'];
                $author_id = $row['user_id'];
            }
        } else if ($report['entity_type'] === 'comment') {
            $q = $pdo->prepare("SELECT content, user_id FROM comments WHERE id = ?");
            $q->execute([$report['entity_id']]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $content = $row['content'];
                $author_id = $row['user_id'];
            }
        }
        
        $msgStmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");

        if (empty($content) || !$author_id) {
            // Content not found or already deleted, dismiss report
            $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?")->execute([$report['id']]);
            
            // Notify reporter that it's already gone
            $gone_msg = "Hello! You recently reported a " . $report['entity_type'] . ". Upon checking, the content has already been deleted (either by the author or another moderator). Thank you for your vigilance!";
            $msgStmt->execute([$agent_id, $reporter_id, $gone_msg]);
            continue;
        }
        
        // Profanity check
        $is_bad = false;
        $text_lower = strtolower($content);
        foreach ($bad_words as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $text_lower)) {
                $is_bad = true;
                break;
            }
        }

        if ($is_bad) {
            // 1. Delete content
            if ($report['entity_type'] === 'post') {
                $pdo->prepare("DELETE FROM community_feed WHERE id = ?")->execute([$report['entity_id']]);
            } else {
                $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$report['entity_id']]);
            }
            
            // 2. Update report status
            $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report['id']]);
            
            // 3. Increment warning count
            $pdo->prepare("UPDATE users SET warnings_count = warnings_count + 1 WHERE id = ?")->execute([$author_id]);
            
            // 4. Send warning to author
            $warning_msg = "WARNING: Your recent " . $report['entity_type'] . " was flagged for violating our community guidelines regarding harsh language. It has been automatically removed by Agent Somnia. Please adhere to the rules, or further actions will be taken.";
            $msgStmt->execute([$agent_id, $author_id, $warning_msg]);
            
            // 5. Send appreciation to reporter
            $appreciation_msg = "Thank you for your report! I have reviewed the " . $report['entity_type'] . " and confirmed it violated our guidelines. It has been removed, and the user has been warned. We appreciate your help in keeping Somnia Social safe!";
            $msgStmt->execute([$agent_id, $reporter_id, $appreciation_msg]);
            
        } else {
            // Not bad
            $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?")->execute([$report['id']]);
            
            // Warn the reporter
            $false_report_msg = "Hello, I have reviewed your report regarding a " . $report['entity_type'] . ". Upon analysis, the content did not violate any of our profanity or toxicity guidelines. Please do not submit false or baseless reports, as this wastes resources.";
            $msgStmt->execute([$agent_id, $reporter_id, $false_report_msg]);
        }
    }


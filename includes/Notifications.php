<?php
class Notifications {
    public static function create($pdo, $user_id, $actor_id, $type, $entity_type, $entity_id, $message, $comment_id = null) {
        if ($user_id == $actor_id && $actor_id !== null) return false; // don't notify self
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, actor_id, type, entity_type, entity_id, message, comment_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$user_id, $actor_id, $type, $entity_type, $entity_id, $message, $comment_id]);
    }

    public static function notifyAll($pdo, $actor_id, $type, $entity_type, $entity_id, $message, $comment_id = null) {
        $stmt = $pdo->query("SELECT id FROM users");
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $insert = $pdo->prepare("INSERT INTO notifications (user_id, actor_id, type, entity_type, entity_id, message, comment_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($users as $uid) {
            if ($uid != $actor_id) {
                $insert->execute([$uid, $actor_id, $type, $entity_type, $entity_id, $message, $comment_id]);
            }
        }
    }
    
    public static function parseMentionsAndNotify($pdo, $text, $actor_id, $entity_type, $entity_id, $comment_id = null) {
        // Check for @everyone first
        if (stripos($text, '@everyone') !== false) {
            // Check if actor is admin
            $stmt = $pdo->prepare("SELECT role, roles FROM users WHERE id = ?");
            $stmt->execute([$actor_id]);
            $actor = $stmt->fetch();
            if ($actor && ($actor['role'] === 'admin' || stripos($actor['roles'], 'admin') !== false)) {
                self::notifyAll($pdo, $actor_id, 'mention', $entity_type, $entity_id, "mentioned @everyone in a " . $entity_type, $comment_id);
            }
        }

        preg_match_all('/@([a-zA-Z0-9_]+)/', $text, $matches);
        if (!empty($matches[1])) {
            $usernames = array_unique($matches[1]);
            foreach ($usernames as $uname) {
                if (strtolower($uname) === 'everyone') continue; // Handled above
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$uname]);
                if ($user_id = $stmt->fetchColumn()) {
                    self::create($pdo, $user_id, $actor_id, 'mention', $entity_type, $entity_id, "mentioned you in a " . $entity_type, $comment_id);
                }
            }
        }
        return preg_replace('/@([a-zA-Z0-9_]+)/', '<a href="user.php?username=$1" style="color:var(--color-primary); text-decoration:none; font-weight:bold;">@$1</a>', $text);
    }
    
    public static function getUnreadCount($pdo, $user_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    }
}
?>

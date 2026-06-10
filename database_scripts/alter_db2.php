<?php
require_once 'config/db.php';
try {
    $pdo->exec("ALTER TABLE news MODIFY COLUMN category ENUM('Community', 'Team', 'Partnership', 'Updates', 'Grants', 'Announcements') NOT NULL");
    $pdo->exec("UPDATE news SET category = 'Community' WHERE category = 'Komunitas'");
    $pdo->exec("UPDATE news SET category = 'Team' WHERE category = 'Tim'");
    echo "News category updated to English.";
} catch (Exception $e) {
    echo $e->getMessage();
}
?>

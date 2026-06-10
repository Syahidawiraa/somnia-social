<?php
require_once 'config/db.php';

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Add is_featured
    $tables = ['news', 'ecosystem_projects', 'events', 'community_feed'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'is_featured'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0");
            echo "Added is_featured to $table.<br>";
        }
    }

    // 2. Fix ENUM issues by converting them to VARCHAR
    $pdo->exec("ALTER TABLE ecosystem_projects MODIFY COLUMN category VARCHAR(100)");
    $pdo->exec("ALTER TABLE ecosystem_projects MODIFY COLUMN status VARCHAR(100)");
    
    $pdo->exec("ALTER TABLE news MODIFY COLUMN category VARCHAR(100)");
    
    $pdo->exec("ALTER TABLE events MODIFY COLUMN type VARCHAR(100)");
    $pdo->exec("ALTER TABLE events MODIFY COLUMN status VARCHAR(100)");
    
    $pdo->exec("ALTER TABLE community_feed MODIFY COLUMN type VARCHAR(100)");
    
    $pdo->exec("ALTER TABLE creators MODIFY COLUMN type VARCHAR(100)");

    echo "Migration completed successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

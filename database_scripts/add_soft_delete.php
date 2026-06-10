<?php
require_once __DIR__ . '/../config/db.php';

try {
    // Add deleted_at to community_feed
    $pdo->exec("ALTER TABLE community_feed ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL");
    echo "Added deleted_at to community_feed.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') { // Column already exists
        echo "Column deleted_at already exists in community_feed.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

try {
    // Add deleted_at to comments
    $pdo->exec("ALTER TABLE comments ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL");
    echo "Added deleted_at to comments.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column deleted_at already exists in comments.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

echo "Database migrations for soft delete completed.\n";

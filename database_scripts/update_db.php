<?php
require_once 'config/db.php';

try {
    $pdo->exec("ALTER TABLE community_feed ADD COLUMN author_avatar VARCHAR(255) NULL");
    echo "Column author_avatar added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column author_avatar already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}

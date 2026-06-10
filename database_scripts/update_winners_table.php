<?php
require_once 'config/db.php';

try {
    // Add x_link column if it doesn't exist
    $pdo->exec("ALTER TABLE event_winners ADD COLUMN x_link VARCHAR(255) NULL AFTER prize;");
    echo "x_link column added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "x_link column already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}

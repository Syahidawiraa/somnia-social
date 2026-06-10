<?php
require_once 'config/db.php';

try {
    $pdo->exec("ALTER TABLE creators ADD COLUMN `rank` INT NULL DEFAULT 9999 AFTER type;");
    echo "Column rank added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Rank column already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}

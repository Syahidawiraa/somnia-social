<?php
require_once 'config/db.php';

try {
    $pdo->exec("ALTER TABLE events MODIFY COLUMN type VARCHAR(100) NOT NULL");
    echo "Column type modified to VARCHAR successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

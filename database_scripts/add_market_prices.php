<?php
require_once __DIR__ . '/../config/db.php';
try {
    $pdo->query("ALTER TABLE prediction_markets ADD COLUMN yes_price DECIMAL(5,4) DEFAULT 0.5000");
    $pdo->query("ALTER TABLE prediction_markets ADD COLUMN no_price DECIMAL(5,4) DEFAULT 0.5000");
    echo "Columns added.";
} catch (Exception $e) {
    echo $e->getMessage();
}

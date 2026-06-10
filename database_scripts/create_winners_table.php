<?php
require_once 'config/db.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS event_winners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        wallet VARCHAR(255),
        prize VARCHAR(255),
        profile_image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $pdo->exec($sql);
    echo "Table event_winners created successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

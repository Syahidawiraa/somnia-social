<?php
require_once 'config/db.php';

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'wallet_address'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN wallet_address VARCHAR(100) UNIQUE NULL");
        echo "Successfully added wallet_address to users table.<br>";
    } else {
        echo "wallet_address column already exists in users table.<br>";
    }
    
    echo "Web3 Migration completed successfully.";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage();
}

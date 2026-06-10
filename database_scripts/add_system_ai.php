<?php
require_once __DIR__ . '/../config/db.php';

try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (id, username, email, password, roles) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        999999, 
        'SystemAI', 
        'ai@somnia.network', 
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 
        '["admin"]'
    ]);
    echo "SystemAI user created/verified successfully.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

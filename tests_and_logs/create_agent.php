<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->prepare('INSERT IGNORE INTO users (username, password, bio) VALUES (?, ?, ?)');
$stmt->execute(['SomniaAgent', 'system_account', 'Official Autonomous Agent of the Somnia Network']);
echo "Done";

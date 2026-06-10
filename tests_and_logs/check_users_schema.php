<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->query('DESCRIBE users');
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($result);

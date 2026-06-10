<?php
require_once __DIR__ . '/../config/db.php';

try {
    // 1. Add 'roles' column
    $pdo->exec("ALTER TABLE users ADD COLUMN roles VARCHAR(255) DEFAULT ''");
    echo "Added 'roles' column successfully.\n";
} catch (Exception $e) {
    echo "Column 'roles' might already exist or error: " . $e->getMessage() . "\n";
}

// 2. Insert Dummy Users
$dummies = [
    [
        'username' => 'alex_solidity',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'bio' => 'Hardcore Solidity & Yul Developer. Exploring Somnia\'s high TPS for DeFi 2.0.',
        'roles' => 'Builder'
    ],
    [
        'username' => 'mia_3d',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'bio' => '3D Environmental Artist for Metaverses. Love building immersive worlds.',
        'roles' => 'Art Core,OG Somniac'
    ],
    [
        'username' => 'zero_knowledge',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'bio' => 'Smart contract auditor and protocol designer. Keeping the Somnia ecosystem safe.',
        'roles' => 'Builder,Somnia Guardian'
    ],
    [
        'username' => 'community_dan',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'bio' => 'Community Manager at Somnia. Here to help and answer your questions!',
        'roles' => 'Somnia Team'
    ],
    [
        'username' => 'crypto_chad',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'bio' => 'Diamond hands since day 1. Looking for the next big Web3 gaming gem.',
        'roles' => 'OG Somniac'
    ]
];

$stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, bio, roles) VALUES (?, ?, ?, ?)");
foreach ($dummies as $d) {
    $stmt->execute([$d['username'], $d['password'], $d['bio'], $d['roles']]);
}
echo "Dummy users inserted.\n";
?>

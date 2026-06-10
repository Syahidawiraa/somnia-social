<?php
require_once __DIR__ . '/../config/db.php';

try {
    // 1. Add balances to users
    $pdo->query("ALTER TABLE users ADD COLUMN balance_usdc DECIMAL(18,2) DEFAULT 1000.00");
    $pdo->query("ALTER TABLE users ADD COLUMN balance_somi DECIMAL(18,2) DEFAULT 1000.00");
} catch (Exception $e) {
    // Columns might already exist
}

try {
    // 2. Create prediction_markets table
    $pdo->query("CREATE TABLE IF NOT EXISTS prediction_markets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        creator_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        start_date DATETIME NOT NULL,
        end_date DATETIME NOT NULL,
        oracle_source VARCHAR(255) NOT NULL,
        status ENUM('active', 'challenging', 'resolved', 'cancelled') DEFAULT 'active',
        final_outcome ENUM('YES', 'NO', 'CANCELLED') NULL,
        challenge_end_date DATETIME NULL,
        total_volume DECIMAL(18,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 3. Create prediction_orders (Limit Order Book)
    $pdo->query("CREATE TABLE IF NOT EXISTS prediction_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        market_id INT NOT NULL,
        user_id INT NOT NULL,
        outcome ENUM('YES', 'NO') NOT NULL,
        order_type ENUM('buy', 'sell') NOT NULL,
        price DECIMAL(5,4) NOT NULL, -- price per share (0.0001 to 0.9999)
        shares DECIMAL(18,4) NOT NULL,
        shares_filled DECIMAL(18,4) DEFAULT 0,
        status ENUM('open', 'filled', 'cancelled') DEFAULT 'open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(market_id, outcome, order_type, price, status)
    )");

    // 4. Create prediction_positions (Shares owned by user)
    $pdo->query("CREATE TABLE IF NOT EXISTS prediction_positions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        market_id INT NOT NULL,
        user_id INT NOT NULL,
        outcome ENUM('YES', 'NO') NOT NULL,
        shares DECIMAL(18,4) DEFAULT 0,
        avg_price DECIMAL(5,4) DEFAULT 0,
        UNIQUE KEY(market_id, user_id, outcome)
    )");

    // 5. Create Prediction Agent Users
    // LPAgent (ID: 999998)
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (id, username, email, password, roles, balance_usdc, balance_somi) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        999998, 
        'LPAgent', 
        'lp@somnia.network', 
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 
        '["agent"]',
        1000000.00, // 1M USDC for liquidity
        1000000.00
    ]);
    
    // OracleAgent (ID: 999997)
    $stmt->execute([
        999997, 
        'OracleAgent', 
        'oracle@somnia.network', 
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 
        '["agent"]',
        1000000.00, 
        1000000.00
    ]);

    echo "Database setup for Prediction Markets completed successfully!\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

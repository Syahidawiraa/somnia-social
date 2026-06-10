CREATE DATABASE IF NOT EXISTS somnia_news;
USE somnia_news;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

INSERT IGNORE INTO users (username, password) VALUES ('admin', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm');

CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    content TEXT NOT NULL,
    category ENUM('Komunitas', 'Tim', 'Partnership', 'Updates', 'Grants', 'Announcements') NOT NULL,
    author VARCHAR(100) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS ecosystem_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category ENUM('Games', 'AI', 'DeFi', 'NFT', 'Social', 'Metaverse') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('Live', 'Testnet', 'Coming Soon') NOT NULL,
    url VARCHAR(255) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS live_stats (
    id INT PRIMARY KEY,
    total_tx VARCHAR(50) NOT NULL,
    active_wallets VARCHAR(50) NOT NULL,
    new_games INT NOT NULL,
    active_users VARCHAR(50) NOT NULL
);

INSERT IGNORE INTO live_stats (id, total_tx, active_wallets, new_games, active_users) VALUES (1, '1.2M+', '45K+', 12, '150K+');

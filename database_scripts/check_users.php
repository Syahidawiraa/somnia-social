<?php
require 'config/db.php';
print_r($pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_ASSOC));

<?php
require_once 'config/db.php';

try {
    $pdo->exec('ALTER TABLE events ADD COLUMN description TEXT AFTER title;');
    echo "Events updated.\n";
} catch (Exception $e) {
    echo "Events error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec('ALTER TABLE creators ADD COLUMN description TEXT AFTER name;');
    echo "Creators updated.\n";
} catch (Exception $e) {
    echo "Creators error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec('ALTER TABLE community_feed ADD COLUMN title VARCHAR(255) AFTER type;');
    echo "Community feed updated.\n";
} catch (Exception $e) {
    echo "Community error: " . $e->getMessage() . "\n";
}
?>

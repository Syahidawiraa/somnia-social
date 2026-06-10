<?php
require_once __DIR__ . '/../config/db.php';
try { $pdo->query('ALTER TABLE likes ADD COLUMN deleted_at DATETIME NULL;'); } catch (Exception $e) { echo $e->getMessage(); }
try { $pdo->query('ALTER TABLE notifications ADD COLUMN deleted_at DATETIME NULL;'); } catch (Exception $e) { echo $e->getMessage(); }
echo "Done";

<?php
require 'config/db.php';
$pdo->exec("UPDATE users SET avatar = 'agent_somnia_avatar.png' WHERE is_agent = 1 OR role = 'agent'");
echo "Done";

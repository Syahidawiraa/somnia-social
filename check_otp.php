<?php
require_once 'config/db.php';
$email = 'sanyxdegivenchy@gmail.com';
$pdo->query("UPDATE users SET is_verified = 1, otp_code = NULL WHERE email = '$email'");
echo "Verified";

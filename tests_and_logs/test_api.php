<?php
require_once 'config/db.php';
$_SESSION['user_id'] = 1; // mock session

$url = 'http://localhost/somnia-news/api_connect_wallet.php';
$data = ['wallet_address' => '0xTestAddress123'];
$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\nCookie: PHPSESSID=" . session_id() . "\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);
echo "Result:\n";
var_dump($result);

<?php
$url = "https://text.pollinations.ai/" . urlencode("What is the latest news about Somnia Network from this week? Search the web and tell me.");
$opts = ["http" => ["method" => "GET", "timeout" => 30]];
$context = stream_context_create($opts);
echo file_get_contents($url, false, $context);

<?php
$url = "https://text.pollinations.ai/" . urlencode("Write a short 2-sentence story about insomnia.");
$opts = [
    "http" => [
        "method" => "GET",
        "timeout" => 15
    ]
];
$context = stream_context_create($opts);
$result = file_get_contents($url, false, $context);
echo "Result:\n" . $result . "\n";

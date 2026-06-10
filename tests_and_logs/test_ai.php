<?php
$system = "You are a helpful assistant.";
$prompt = "Hello, what is 1+1?";
$data = json_encode([
    "messages" => [
        ["role" => "system", "content" => $system],
        ["role" => "user", "content" => $prompt]
    ]
]);
$opts = [
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/json\r\n",
        "content" => $data,
        "timeout" => 30
    ]
];
$contextStream = stream_context_create($opts);
$fallbackOutput = @file_get_contents("https://text.pollinations.ai/", false, $contextStream);
echo "Response: " . $fallbackOutput;

<?php
require_once 'includes/SomniaAgent.php';
$context = SomniaAgent::getRealtimeContext();
echo "Context length: " . strlen($context) . "\n";
$output = SomniaAgent::generatePost('Gaming on Web3');
echo "Output:\n" . $output;

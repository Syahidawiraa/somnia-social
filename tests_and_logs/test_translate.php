<?php
require_once 'includes/SomniaAgent.php';
$text = "1️⃣ 🎮 **Web3 gaming’s future is already here** – on a network that processes 100k+ TPS with sub-second finality. Somnia’s 'Agentic L1' lets you deploy massive, AI-powered metaverses without the gas-price heartbreak of other chains. #SomniaNetwork #Web3Gaming";
$translated = SomniaAgent::translateText($text);
echo "Translated:\n" . $translated . "\n";

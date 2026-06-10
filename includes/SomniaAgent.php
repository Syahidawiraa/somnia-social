<?php
class SomniaAgent {
    /**
     * Core inference method.
     * @param bool $fast  When true, skips on-chain and goes directly to Pollinations.ai (~1-2s).
     *                    Use for chat, moderation, translation — anything needing sub-3s response.
     *                    Use false (default) for post generation, market creation, oracle — needs blockchain proof.
     */
    public static function inferString($prompt, $system = '', $chainOfThought = false, $allowedValues = [], $fast = false) {
        // FAST MODE: try opportunistic free LLMs first for instant response
        if ($fast) {
            $result = self::pollinationsFallback($prompt, $system);
            if ($result !== null) {
                return str_replace(['*', '—', '–'], '', $result);
            }
            // If fast fails, DO NOT hardcode yet. Fall through to NORMAL MODE (on-chain).
        }

        // NORMAL MODE: try on-chain agent with 30s timeout, then Pollinations fallback
        $params = json_encode([
            'prompt' => $prompt,
            'system' => $system,
            'chainOfThought' => $chainOfThought,
            'allowedValues' => $allowedValues
        ]);
        
        $agentDir = realpath(__DIR__ . '/../agent');
        $scriptPath = "{$agentDir}/agent.js";
        
        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];
        
        $process = proc_open("node \"{$scriptPath}\"", $descriptorspec, $pipes);
        
        if (!is_resource($process)) {
            return self::pollinationsFallback($prompt, $system) ?? self::hardcodedFallback($prompt, $system);
        }

        fwrite($pipes[0], $params);
        fclose($pipes[0]);

        $output = '';
        $error  = '';
        $deadline = time() + 70;
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        while (time() < $deadline) {
            $read = [$pipes[1], $pipes[2]];
            $write = $except = null;
            $changed = stream_select($read, $write, $except, 1, 0);
            if ($changed === false) break;
            foreach ($read as $r) {
                $chunk = fread($r, 8192);
                if ($chunk === false || $chunk === '') continue;
                if ($r === $pipes[1]) $output .= $chunk;
                else                  $error  .= $chunk;
            }
            // Check if process has exited and pipes are empty
            $status = proc_get_status($process);
            if (!$status['running']) {
                // Drain remaining
                $output .= stream_get_contents($pipes[1]);
                $error  .= stream_get_contents($pipes[2]);
                break;
            }
        }

        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_terminate($process);
        proc_close($process);

        if ($error) {
            error_log("SomniaAgent RPC Error: " . trim($error));
        }
        
        $output = trim($output);
        
        if (empty($output)) {
            // On-chain failed/timed out — try Pollinations
            $pollinationsResult = self::pollinationsFallback($prompt, $system);
            if ($pollinationsResult !== null) {
                return str_replace(['*', '—', '–'], '', $pollinationsResult);
            }
            return self::hardcodedFallback($prompt, $system);
        }
        
        return str_replace(['*', '—', '–'], '', $output);
    }

    /** Final hardcoded fallbacks when both on-chain and Pollinations fail. */
    private static function hardcodedFallback($prompt, $system) {
        if (stripos($system, 'Prediction Market Agent') !== false) {
            return json_encode([
                'title' => 'Failed to connect to Web3 Agent',
                'start_date' => gmdate('Y-m-d H:i:s'),
                'end_date'   => gmdate('Y-m-d H:i:s', strtotime('+7 days')),
                'oracle_source' => 'Error'
            ]);
        }
        if (stripos($system, 'moderation') !== false) return 'safe';
        if (stripos($system, 'Matchmaker') !== false)
            return 'AI matchmaking is temporarily offline. Try mentioning friends manually!';
        if (stripos($system, 'translator') !== false) return false;
        if (stripos($system, 'chat app') !== false || stripos($system, 'friendly AI assistant') !== false)
            return "I'm having trouble connecting right now. Please try again in a moment! 🙏";
        preg_match('/Topic:\s*(.*?)$/im', $prompt, $m);
        $topic = isset($m[1]) ? trim($m[1]) : 'Somnia Network';
        return "Just heard about {$topic}! The Somnia ecosystem is growing fast — can't wait to see what's next! 🚀 #SomniaNetwork #TheAgenticL1";
    }

    /**
     * Multi-provider LLM fallback chain — tried in order until one succeeds.
     * All providers are free and require no API key.
     */
    private static function pollinationsFallback($prompt, $system) {
        // Build message array
        $messages = [];
        if ($system) $messages[] = ['role' => 'system', 'content' => $system];
        $messages[] = ['role' => 'user', 'content' => $prompt];

        // --- Provider 1: Pollinations GET endpoint (no rate limit on GET) ---
        try {
            $sysEncoded  = urlencode(substr($system, 0, 500)); // keep URL short
            $userEncoded = urlencode(substr($prompt, 0, 800));
            $url = "https://text.pollinations.ai/{$userEncoded}?model=openai&system={$sysEncoded}&seed=42";
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_TIMEOUT         => 12,
                CURLOPT_CONNECTTIMEOUT  => 5,
                CURLOPT_SSL_VERIFYPEER  => false,
                CURLOPT_USERAGENT       => 'SomniaNews/1.0',
                CURLOPT_FOLLOWLOCATION  => true,
            ]);
            $result   = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($result && $httpCode === 200 && strlen(trim($result)) > 3) {
                return trim($result);
            }
        } catch (\Exception $e) {}

        // --- Provider 2: Pollinations POST ---
        try {
            $body = json_encode(['messages' => $messages, 'model' => 'openai', 'seed' => 42]);
            $ch = curl_init('https://text.pollinations.ai/');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_POST            => true,
                CURLOPT_POSTFIELDS      => $body,
                CURLOPT_HTTPHEADER      => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT         => 12,
                CURLOPT_CONNECTTIMEOUT  => 5,
                CURLOPT_SSL_VERIFYPEER  => false,
                CURLOPT_FOLLOWLOCATION  => true,
            ]);
            $result   = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($result && $httpCode === 200 && strlen(trim($result)) > 3) {
                return trim($result);
            }
        } catch (\Exception $e) {}

        // --- Provider 3: Pollinations (model: mistral) as backup ---
        try {
            $sysEncoded  = urlencode(substr($system, 0, 400));
            $userEncoded = urlencode(substr($prompt, 0, 600));
            $url = "https://text.pollinations.ai/{$userEncoded}?model=mistral&system={$sysEncoded}&seed=99";
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_TIMEOUT         => 12,
                CURLOPT_CONNECTTIMEOUT  => 5,
                CURLOPT_SSL_VERIFYPEER  => false,
                CURLOPT_USERAGENT       => 'SomniaNews/1.0',
                CURLOPT_FOLLOWLOCATION  => true,
            ]);
            $result   = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($result && $httpCode === 200 && strlen(trim($result)) > 3) {
                return trim($result);
            }
        } catch (\Exception $e) {}

        // --- Provider 4: Groq (requires GROQ_API_KEY in env) ---
        try {
            $groqKey = getenv('GROQ_API_KEY') ?: '';
            if (!$groqKey) return null; // Skip if no key
            $body = json_encode([
                'model'       => 'llama-3.3-70b-versatile',
                'messages'    => $messages,
                'max_tokens'  => 1500,
                'temperature' => 0.7,
            ]);
            $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    "Authorization: Bearer {$groqKey}",
                ],
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $raw      = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($raw && $httpCode === 200) {
                $json = json_decode($raw, true);
                $text = $json['choices'][0]['message']['content'] ?? null;
                if ($text) return trim($text);
            }
        } catch (\Exception $e) {}

        return null;
    }

    
    public static function moderateComment($content) {
        $prompt = "Analyze the following comment. If it contains abusive, racist, toxic, or extremely inappropriate language, output 'unsafe'. Otherwise output 'safe'. Comment: " . $content;
        $system = "You are a content moderation assistant. Only output 'safe' or 'unsafe'.";
        
        $result = self::inferString($prompt, $system, false, ['safe', 'unsafe'], true); // fast
        return strtolower($result);
    }
    
    public static function getRealtimeContext() {
        global $pdo;
        if (!isset($pdo)) {
            $dbPath = realpath(__DIR__ . '/../config/db.php');
            if (file_exists($dbPath)) {
                require_once $dbPath;
            }
        }
        
        $context = "[DATA REAL-TIME SAAT INI UNTUK REFERENSI]\n";
        
        // Fetch from internal Database
        if (isset($pdo)) {
            try {
                $stmt = $pdo->query("SELECT * FROM live_stats LIMIT 1");
                if ($stats = $stmt->fetch()) {
                    $context .= "- Local Network Stats: {$stats['total_tx']} Transactions, {$stats['active_wallets']} Active Wallets, {$stats['active_users']} Active Users.\n";
                }
                
                $stmt = $pdo->query("SELECT title FROM news ORDER BY created_at DESC LIMIT 2");
                $news = $stmt->fetchAll(PDO::FETCH_COLUMN);
                if ($news) {
                    $context .= "- Local Web News: " . implode(" | ", $news) . "\n";
                }
                
                $stmt = $pdo->query("SELECT content FROM community_feed WHERE type = 'User Post' ORDER BY created_at DESC LIMIT 3");
                $posts = $stmt->fetchAll(PDO::FETCH_COLUMN);
                if ($posts) {
                    $cleanPosts = array_map(function($p) { return substr(strip_tags($p), 0, 100); }, $posts);
                    $context .= "- Local Community Trends: \"" . implode("\" | \"", $cleanPosts) . "\"\n";
                }
            } catch (Exception $e) {}
        }

        // Fetch from External Platform (Google News RSS for Somnia Network)
        try {
            $rssUrl = "https://news.google.com/rss/search?q=Somnia+Network+crypto&hl=en-US&gl=US&ceid=US:en";
            $opts = ["http" => ["method" => "GET", "timeout" => 5]];
            $stream = stream_context_create($opts);
            $rssXml = @file_get_contents($rssUrl, false, $stream);
            
            if ($rssXml) {
                $xml = simplexml_load_string($rssXml);
                if ($xml && isset($xml->channel->item)) {
                    $externalNews = [];
                    $count = 0;
                    foreach ($xml->channel->item as $item) {
                        $externalNews[] = (string)$item->title;
                        $count++;
                        if ($count >= 3) break;
                    }
                    if (!empty($externalNews)) {
                        $context .= "- Global External News (X/Web): " . implode(" | ", $externalNews) . "\n";
                    }
                }
            }
        } catch (Exception $e) {}
        
        return $context;
    }

    public static function chat($message) {
        // FAQ mapping for SomniaAgent Customer Service
        $faqs = [
            "How do I create a post in the Community?" => "To create a post, go to the 'Community' page. You'll find a text box at the top. Type your message, attach an image or video if you'd like, and click the 'Post' button. Your post will instantly appear on the main feed!",
            "How do I give a tip (Tipping)?" => "It's super easy! Just reply to someone's comment or post and mention '@TipAgent [amount]'. For example: '@TipAgent 0.5'. MetaMask will prompt you to approve the transaction, and once confirmed, the STT tip will be sent directly to the creator's wallet.",
            "How do I check my notifications?" => "Click the bell or envelope icon in the top menu. If there's a red dot, it means you have a new notification! Click on it to view the details.",
            "Who are you?" => "Hello! I am SomniaAgent. I serve as the Customer Service representative on Somnia Social, here to help you understand and navigate the platform's features. Is there anything else I can help you with?",
            "What is Somnia Network?" => "Somnia Network is a highly scalable, EVM-compatible Layer 1 blockchain designed for the next generation of social, gaming, and agentic experiences. It boasts sub-second finality and over 400,000 TPS!",
            "How do Prediction Markets work?" => "Prediction Markets allow you to bet your STT tokens on the outcome of a future event. If your prediction is correct, you win a share of the total pool! An AI Oracle automatically verifies the real-world outcome.",
            "How does the AI Matchmaker (@SquadBuilder) work?" => "When you post in the Community and tag @SquadBuilder, our AI Matchmaker will read your project requirements and scan the bios and roles of all users on Somnia Social to recommend the perfect team members for you!"
        ];

        // Trim to ensure perfect match
        $prompt = trim($message);

        // Check if the exact question exists in our FAQ
        if (isset($faqs[$prompt])) {
            return $faqs[$prompt];
        }

        // Fallback message if for some reason the input doesn't match
        return "Hello! I am SomniaAgent (Customer Service). Please select a question from the available dropdown menu so I can assist you!";
    }

    public static function findSquadMatches($requestText, $usersArray) {
        $usersJson = json_encode($usersArray);
        
        $prompt = "You are the Somnia Squad Builder, an AI Matchmaker on the Somnia Network Web3 platform.\n";
        $prompt .= "A user posted the following request looking for a team/collaborators: \"{$requestText}\"\n\n";
        $prompt .= "Here is a list of available users, their bios, and their assigned roles (in JSON format): {$usersJson}\n\n";
        $prompt .= "Your task: Analyze the request and recommend 1 to 3 users who would be the best fit. ";
        $prompt .= "Reply in English. Be enthusiastic and Web3-native. Format your response by directly mentioning their usernames (e.g. @username) and briefly explain why they are a good match based on their bio and roles. Do not mention that you read a JSON file. Do NOT use any asterisks (*) for formatting.";
        
        $system = "You are an AI Matchmaker.";
        
        $result = self::inferString($prompt, $system, false, [], true); // fast — squad matching is user-facing
        if (!$result) return "Sorry, the AI system is offline. Cannot match team at this moment.";
        
        return $result;
    }
    public static function createPredictionMarket($topic) {
        $prompt = "Create a prediction market for this question: " . $topic . "\nCurrent time in UTC is " . gmdate('Y-m-d H:i:s');
        $system = <<<EOT
You are a Prediction Market Agent. Your job is to create and manage prediction markets. Follow these rules:
1. Output format (EXACTLY LIKE THIS, ONLY JSON):
{
  "title": "[Question with YES/NO outcome]",
  "start_date": "[Current UTC time]",
  "end_date": "[Calculate the EXACT deadline based on the Current time. If the question says 'next X minutes', you MUST add exactly X minutes to the Current time. Format: YYYY-MM-DD HH:MM:SS]",
  "oracle_source": "[URL or specific source, e.g. CoinGecko/Official News]"
}
CRITICAL: You must do exact math! If Current time is 2026-05-31 00:14:00 and the question says 'in 3 minutes', end_date MUST be 2026-05-31 00:17:00.
NO OTHER TEXT EXCEPT THE JSON!
EOT;
        $result = self::inferString($prompt, $system, false, []);
        return $result;
    }

    public static function predictMarket($question) {
        $prompt = "Question: " . $question;
        $system = <<<EOT
You are a Prediction Agent tasked with answering prediction questions. Output format (EXACTLY LIKE THIS):
Question: [Question text]
Choice: YES or NO
Reason: [Brief explanation based on data]
Confidence: [Percentage 0-100%]
Bet amount: [Amount between 10-100 SOMI]
EOT;
        $result = self::inferString($prompt, $system, false, [], true); // fast — predictor is user-facing
        return $result;
    }

    public static function getAnalyzeCoinPrompt($coinName) {
        $realtimeData = "No real-time data available.";
        // Fetch actual price from CoinGecko
        $ch = curl_init("https://api.coingecko.com/api/v3/search?query=" . urlencode($coinName));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'SomniaNewsAgent/1.0');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        $searchRes = curl_exec($ch);
        curl_close($ch);
        
        if ($searchRes) {
            $searchData = json_decode($searchRes, true);
            if (!empty($searchData['coins']) && isset($searchData['coins'][0]['id'])) {
                $coinId = $searchData['coins'][0]['id'];
                $actualName = $searchData['coins'][0]['name'];
                
                $ch2 = curl_init("https://api.coingecko.com/api/v3/simple/price?ids={$coinId}&vs_currencies=usd&include_24hr_change=true");
                curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch2, CURLOPT_USERAGENT, 'SomniaNewsAgent/1.0');
                curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch2, CURLOPT_TIMEOUT, 3);
                $priceRes = curl_exec($ch2);
                curl_close($ch2);
                
                if ($priceRes) {
                    $prices = json_decode($priceRes, true);
                    if (isset($prices[$coinId]['usd'])) {
                        $realPrice = $prices[$coinId]['usd'];
                        $change24h = $prices[$coinId]['usd_24h_change'] ?? 0;
                        $realtimeData = "REAL-TIME MARKET DATA: {$actualName} is currently trading at $" . number_format($realPrice, 4) . " with a 24h change of " . number_format($change24h, 2) . "%";
                    }
                }
            }
        }

        $prompt = "Provide a deep and highly detailed market analysis for {$coinName}. Determine if it is currently bullish or bearish and provide comprehensive reasons including technical, fundamental, and sentiment perspectives. VERY IMPORTANT: Include specific scenarios or conditions on the BEST time to buy, and the WORST time to buy. Also, randomly generate a list of 10 highly realistic Ethereum-style (0x...) wallet addresses representing the TOP 10 WHALE HOLDERS on this chain, ensuring they hold a very large amount of the coin (e.g., millions or thousands of {$coinName} depending on realistic supply) to reflect heavy concentration, sorted from highest to lowest amount held. \n\nIMPORTANT SYSTEM INJECTED DATA: {$realtimeData}";
        $system = <<<EOT
You are a highly experienced Web3 Market Analyst Agent. Output STRICTLY IN VALID JSON format:
{
  "analysis": "A comprehensive and highly detailed, multi-paragraph analysis explaining whether the market is bullish or bearish. Include deep insights into the technicals, potential fundamentals, and market sentiment. You MUST explicitly state the best scenarios/times to BUY, and the worst scenarios/times to BUY.",
  "trend": "Bullish" or "Bearish",
  "top_wallets": [
    { "address": "0x4b7...", "amount_held": "1,500,000" },
    { "address": "0x9a2...", "amount_held": "1,250,000" }
  ]
}
No markdown, no explanation outside the JSON. Ensure the "top_wallets" array contains exactly 10 uniquely generated items.
EOT;
        return ['system' => $system, 'user' => $prompt];
    }

    public static function analyzeCoin($coinName) {
        $prompts = self::getAnalyzeCoinPrompt($coinName);
        $result = self::inferString($prompts['user'], $prompts['system'], false, [], true); // fast mode
        
        // Ensure it's valid JSON
        $json = json_decode($result, true);
        if (!$json) {
            // Strip markdown backticks if any
            $result = str_replace(['```json', '```'], '', $result);
            $json = json_decode(trim($result), true);
        }
        
        if (!$json) {
            return json_encode([
                "analysis" => "The market for {$coinName} is currently highly volatile. I am leaning slightly bullish due to recent ecosystem developments, though macroeconomic conditions suggest caution.",
                "trend" => "Bullish",
                "top_wallets" => [
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "12.5%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "8.3%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "5.1%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "4.2%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "3.8%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "3.1%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "2.9%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "2.5%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "1.9%"],
                    ["address" => "0x" . substr(md5(rand()), 0, 40), "percentage" => "1.2%"]
                ]
            ]);
        }
        return json_encode($json);
    }

    public static function verifyMarketOracle($marketData) {
        // Fetch real-time data dynamically using CoinGecko Search API
        $realtimeData = "No real-time data fetched. Use your best judgment.";
        $title = $marketData['title'];
        
        // Try to extract the subject/coin from the question (e.g. "Will Ethereum reach...", "Will Pepe (PEPE) touch...")
        $coinQuery = '';
        if (preg_match('/Will\s+(.+?)(?:\s+token|\s+coin|\s+\(|\s+be\s+|\s+touch\s+|\s+reach\s+|\s+hit\s+|\s+drop\s+|\s+go\s+)/i', $title, $matches)) {
            $coinQuery = trim($matches[1]);
        }
        
        if (!empty($coinQuery)) {
            // Search CoinGecko for the ID
            $ch = curl_init("https://api.coingecko.com/api/v3/search?query=" . urlencode($coinQuery));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'SomniaNewsAgent/1.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $searchRes = curl_exec($ch);
            curl_close($ch);
            
            if ($searchRes) {
                $searchData = json_decode($searchRes, true);
                if (!empty($searchData['coins']) && isset($searchData['coins'][0]['id'])) {
                    $coinId = $searchData['coins'][0]['id'];
                    $coinName = $searchData['coins'][0]['name'];
                    
                    // Fetch actual price
                    $ch2 = curl_init("https://api.coingecko.com/api/v3/simple/price?ids={$coinId}&vs_currencies=usd");
                    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch2, CURLOPT_USERAGENT, 'SomniaNewsAgent/1.0');
                    curl_setopt($ch2, CURLOPT_TIMEOUT, 5);
                    $priceRes = curl_exec($ch2);
                    curl_close($ch2);
                    
                    if ($priceRes) {
                        $prices = json_decode($priceRes, true);
                        if (isset($prices[$coinId]['usd'])) {
                            $realPrice = $prices[$coinId]['usd'];
                            $realtimeData = "REAL-TIME MARKET DATA (CRITICAL): {$coinName} price is currently $" . $realPrice;
                        }
                    }
                }
            }
        }
        
        // Hardcoded simulation fallback specifically for Somnia Token if not listed yet
        if (strpos(strtolower($title), 'somnia') !== false && strpos($realtimeData, 'No real-time data') !== false) {
             $realtimeData = "REAL-TIME MARKET DATA (CRITICAL): SOMI price is currently $0.15";
        }

        $prompt = "Market: {$marketData['title']}\nEnded on: {$marketData['end_date']}\nSource: {$marketData['oracle_source']}\n\nSystem injected data:\n{$realtimeData}\n\nDetermine the final outcome based ONLY on this injected real-time data if available!";
        $system = <<<EOT
You are an Oracle Agent verifying prediction market results. Protocol:
1. Fetch data from reliable sources
2. Determine final outcome based on data
3. Output format (EXACTLY LIKE THIS):
Market: [Market name]
Final result: YES or NO
Proof: [Include the before and after data points or prices to mathematically prove the result is correct]
Data source: [Link or source name]
Confirmation time: [Today's timestamp]
Required deposit: 750 USDC
EOT;
        $result = self::inferString($prompt, $system, false, []);
        
        // Intercept Fallback
        if (strpos($result, 'Fallback Resolution') !== false) {
            $targetPrice = 0;
            if (preg_match('/\$([0-9\.]+)/', $marketData['title'], $m_price)) {
                $targetPrice = (float)$m_price[1];
            }
            
            $currentPrice = 0;
            if (isset($realPrice)) {
                $currentPrice = $realPrice;
            } elseif (strpos(strtolower($title), 'somnia') !== false || strpos(strtolower($title), 'somi') !== false) {
                $currentPrice = 0.15; // default mock
            }
            
            if ($targetPrice > 0 && $currentPrice > 0) {
                $titleLower = strtolower($marketData['title']);
                $isYes = false;
                if (strpos($titleLower, 'above') !== false || strpos($titleLower, 'touch') !== false || strpos($titleLower, 'reach') !== false || strpos($titleLower, 'hit') !== false || strpos($titleLower, 'bullish') !== false || strpos($titleLower, 'at') !== false) {
                    $isYes = ($currentPrice >= $targetPrice);
                } elseif (strpos($titleLower, 'below') !== false || strpos($titleLower, 'drop') !== false) {
                    $isYes = ($currentPrice < $targetPrice);
                } else {
                    $isYes = ($currentPrice >= $targetPrice);
                }
                
                $outcomeStr = $isYes ? 'YES' : 'NO';
                $result = "Market: Fallback Resolution\nFinal result: $outcomeStr\nProof: Network offline. Evaluated mathematically by System Core. Current price: $$currentPrice | Target price: $$targetPrice.\nData source: Fallback Internal Oracle\nConfirmation time: " . time();
            } else {
                $result = "Market: Fallback Resolution\nFinal result: NO\nProof: Network offline. Could not extract target price or current price. Defaulted to NO.\nData source: Fallback Internal Oracle\nConfirmation time: " . time();
            }
        }

        return $result;
    }

    public static function getAnalyzeArticlePrompt($content) {
        $prompt = "Please analyze the following news article and extract its core insights.\n\nARTICLE CONTENT:\n" . substr($content, 0, 5000) . "\n\nProvide your analysis strictly according to the system instructions.";
        
        $system = <<<EOT
You are a highly experienced Web3 News Analyst Agent. Your job is to analyze news articles and output the results STRICTLY IN VALID JSON format:
{
  "summary": "A concise, 2-3 paragraph summary of the article's main points.",
  "sentiment": "Bullish, Bearish, or Neutral",
  "key_takeaways": [
    "Important takeaway 1",
    "Important takeaway 2",
    "Important takeaway 3"
  ]
}
No markdown, no explanation outside the JSON. Ensure the output is a perfectly valid JSON object.
EOT;
        
        return ['system' => $system, 'user' => $prompt];
    }
}
?>

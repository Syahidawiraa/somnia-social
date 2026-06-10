<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['slug'])) {
    header("Location: index.php");
    exit;
}

$slug = $_GET['slug'];
$stmt = $pdo->prepare("SELECT * FROM news WHERE slug = :slug");
$stmt->execute([':slug' => $slug]);
$news = $stmt->fetch();

if (!$news) {
    die("<div style='color: #fff; background: #09090b; border: 1px solid #222225; padding: 2rem; font-family: monospace; height: 100vh; display: flex; align-items:center; justify-content:center; flex-direction: column;'><h2>Error 404: Article not found.</h2> <a href='index.php' style='color:#fff; text-decoration: underline; margin-top: 1rem;'>Return to home</a></div>");
}

$news_id = $news['id'];


// Fetch comments
$stmt = $pdo->prepare("SELECT c.*, u.username, u.avatar FROM comments c JOIN users u ON c.user_id = u.id WHERE c.entity_type = 'news' AND c.entity_id = ? ORDER BY c.created_at ASC");
$stmt->execute([$news_id]);
$comments = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container article-section">
    <div class="article-header">
        <div class="news-meta" style="justify-content: flex-start; gap: 1rem; margin-bottom: 1rem;">
            <span class="category"><?= htmlspecialchars($news['category']) ?></span>
            <span>By <?= htmlspecialchars($news['author']) ?> | <?= date('F d, Y', strtotime($news['created_at'])) ?></span>
        </div>
        <h1 class="article-title"><?= htmlspecialchars($news['title']) ?></h1>
    </div>

    <?php if ($news['image']): ?>
        <img src="uploads/<?= htmlspecialchars($news['image']) ?>" alt="<?= htmlspecialchars($news['title']) ?>" class="article-image somnia-lightbox" style="cursor:zoom-in;">
    <?php endif; ?>

    <div class="article-body">
        <?= nl2br(htmlspecialchars($news['content'])) ?>
    </div>

    <!-- Agent Analysis Section -->
    <div style="margin-top: 3rem; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; padding: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-robot" style="color: var(--color-primary);"></i> AI Article Analyst
            </h2>
            <button id="btnAnalyzeArticle" class="btn btn-primary" onclick="analyzeArticle(<?= $news_id ?>)" style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-search-dollar"></i> Extract Insights (STT)
            </button>
        </div>

        <div id="agentArticleResult" style="display: none;">
            <div style="background: rgba(0,0,0,0.2); border-left: 4px solid var(--color-primary); padding: 1.5rem; border-radius: 4px; margin-bottom: 2rem;">
                <h3 style="margin-top: 0; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                    Sentiment: <span id="articleSentimentBadge" style="padding: 0.2rem 0.6rem; border-radius: 4px; font-size: 0.9rem;"></span>
                </h3>
                <h4 style="margin-bottom: 0.5rem; color: #fff;">AI Summary</h4>
                <p id="articleSummaryText" style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 1.5rem;"></p>
                <h4 style="margin-bottom: 0.5rem; color: #fff;">Key Takeaways</h4>
                <ul id="articleTakeawaysList" style="color: var(--color-text-muted); line-height: 1.6; padding-left: 1.5rem; margin-bottom: 0;">
                </ul>
            </div>
        </div>
    </div>
    
    <div class="my-4">
        <a href="news.php" class="btn">&lt;&lt; Back to News</a>
    </div>

<script src="https://cdn.ethers.io/lib/ethers-5.2.umd.min.js" type="application/javascript"></script>
<script>
const platformAddress = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
const agentId = "12847293847561029384"; // LLM Inference

const platformAbi = [
    "function createRequest(uint256 agentId, address callbackAddress, bytes4 callbackSelector, bytes calldata payload) payable returns (uint256)",
    "function getRequestDeposit() view returns (uint256)",
    "event RequestFinalized(uint256 indexed requestId, uint8 status)",
    "event RequestCreated(uint256 indexed requestId, uint256 indexed agentId, uint256 perAgentBudget, bytes payload, address[] subcommittee)",
    "function submitResponse(uint256 requestId, bytes result, uint256 receipt, bool success, uint256 executionCost)"
];

const agentAbi = [
    "function inferChat(string[] roles, string[] messages, bool chainOfThought) returns (string)"
];

async function analyzeArticle(articleId) {
    if (!window.ethereum) {
        alert("Please install MetaMask to use this feature.");
        return;
    }

    if (typeof window.requireWallet === 'function' && !window.requireWallet()) {
        return;
    }

    const btn = document.getElementById('btnAnalyzeArticle');
    const resultDiv = document.getElementById('agentArticleResult');
    
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    btn.disabled = true;
    resultDiv.style.display = 'none';

    try {
        // Switch network
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: '0xc488' }], // Somnia Testnet 50312
            });
        } catch (switchError) {
            if (switchError.code === 4902) {
                try {
                    await window.ethereum.request({
                        method: 'wallet_addEthereumChain',
                        params: [{
                            chainId: '0xc488',
                            chainName: 'Somnia Testnet',
                            nativeCurrency: {
                                name: 'STT',
                                symbol: 'STT',
                                decimals: 18
                            },
                            rpcUrls: ['https://dream-rpc.somnia.network'],
                            blockExplorerUrls: ['https://testnet.explorer.somnia.network']
                        }]
                    });
                } catch (addError) {
                    throw new Error("Failed to add Somnia Testnet to MetaMask.");
                }
            } else {
                throw switchError;
            }
        }

        // Fetch prompt
        const resp = await fetch(`api/get_article_analysis_prompt.php?id=${articleId}`);
        const pData = await resp.json();
        if (!pData.success) {
            if(pData.error.includes('logged in')) window.location.href='login.php';
            throw new Error(pData.error);
        }

        
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Waiting Tx...';
        
        if (typeof ensureSomniaNetwork === 'function') { await ensureSomniaNetwork(window.ethereum); }
        const provider = new ethers.providers.Web3Provider(window.ethereum);
        const signer = provider.getSigner();
        const platformContract = new ethers.Contract(platformAddress, platformAbi, signer);
        const agentIface = new ethers.utils.Interface(agentAbi);

        const payload = agentIface.encodeFunctionData("inferChat", [
            ["system", "user"],
            [pData.system, pData.user],
            false
        ]);

        const reserve = await platformContract.getRequestDeposit();
        const reward = ethers.utils.parseEther("0.21"); // 0.07 STT * 3
        const deposit = reserve.add(reward);

        // Pre-check balance
        const userAddress = await signer.getAddress();
        const userBalance = await provider.getBalance(userAddress);
        const requiredBalance = deposit.add(ethers.utils.parseEther("0.005"));

        if (userBalance.lt(requiredBalance)) {
            throw new Error(`Insufficient STT Balance! You need ~${parseFloat(ethers.utils.formatEther(requiredBalance)).toFixed(3)} STT.`);
        }

        const tx = await platformContract.createRequest(
            agentId,
            "0x0000000000000000000000000000000000000000",
            "0x00000000",
            payload,
            { value: deposit }
        );

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Confirming...';
        const receipt = await tx.wait();

        let reqId;
        for (const log of receipt.logs) {
            try {
                const parsed = platformContract.interface.parseLog(log);
                if (parsed.name === 'RequestCreated') {
                    reqId = parsed.args.requestId;
                    break;
                }
            } catch(e) {}
        }
        if (!reqId) throw new Error("Request ID not found in transaction logs.");

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> AI Thinking...';

        let foundLog = null;
        const filter = platformContract.filters.RequestFinalized(reqId);
        
        for (let i = 0; i < 40; i++) {
            await new Promise(r => setTimeout(r, 2000));
            const logs = await provider.getLogs({
                ...filter,
                fromBlock: receipt.blockNumber,
                toBlock: 'latest'
            });
            if (logs.length > 0) {
                foundLog = logs[0];
                break;
            }
        }

        if (!foundLog) throw new Error("On-chain request timed out.");
        
        const parsedFinalized = platformContract.interface.parseLog(foundLog);
        if (parsedFinalized.args.status !== 2) throw new Error("Agent execution failed.");

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Decoding...';
        const finalTx = await provider.getTransaction(foundLog.transactionHash);
        const decodedInput = platformContract.interface.decodeFunctionData("submitResponse", finalTx.data);
        const decodedString = agentIface.decodeFunctionResult("inferChat", decodedInput.result)[0];

        let finalJsonStr = decodedString.replace(/[*—–]/g, '');
        finalJsonStr = finalJsonStr.replace(/```json/gi, '').replace(/```/g, '').trim();

        let data;
        try {
            data = JSON.parse(finalJsonStr);
        } catch(e) {
            throw new Error("Agent returned invalid JSON.");
        }

        // Update UI
        const badge = document.getElementById('articleSentimentBadge');
        badge.textContent = data.sentiment;
        if (data.sentiment.toLowerCase().includes('bull')) {
            badge.style.background = 'rgba(0, 255, 0, 0.1)';
            badge.style.color = '#00ff00';
        } else if (data.sentiment.toLowerCase().includes('bear')) {
            badge.style.background = 'rgba(255, 0, 0, 0.1)';
            badge.style.color = '#ff3333';
        } else {
            badge.style.background = 'rgba(255, 255, 255, 0.1)';
            badge.style.color = '#ffffff';
        }

        document.getElementById('articleSummaryText').textContent = data.summary;

        const ul = document.getElementById('articleTakeawaysList');
        ul.innerHTML = '';
        data.key_takeaways.forEach(point => {
            const li = document.createElement('li');
            li.textContent = point;
            li.style.marginBottom = '0.5rem';
            ul.appendChild(li);
        });

        resultDiv.style.display = 'block';

    } catch (err) {
        console.error("Agent Error:", err);
        let msg = err.message || 'An error occurred.';
        if (msg.includes('UNPREDICTABLE_GAS_LIMIT') || msg.includes('execution reverted')) {
            msg = "Transaction failed (likely out of STT gas).";
        } else if (msg.includes('user rejected')) {
            msg = "Transaction canceled.";
        }
        alert(msg);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}
</script>

    <!-- Comments Section -->
    <div id="comments" style="margin-top: 4rem; padding-top: 2rem; border-top: 1px solid var(--color-border);">
        <h2 style="margin-bottom: 2rem;">Comments (<?= count($comments) ?>)</h2>

        <?php if (isset($_SESSION['user_id'])): ?>
            <div style="background:var(--color-surface); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border); margin-bottom: 2rem;">
                <form class="ajax-comment-form">
                    <input type="hidden" name="entity_type" value="news">
                    <input type="hidden" name="entity_id" value="<?= $news_id ?>">
                    <textarea name="content" class="form-control" rows="3" placeholder="Leave a reply... You can use @username to mention someone." required style="width:100%; padding:1rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px; margin-bottom:1rem; resize:vertical;"></textarea>
                    <div style="text-align:right;">
                        <button type="submit" class="btn btn-primary">Post Comment</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div style="margin-bottom: 2rem; padding: 1.5rem; background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); text-align:center;">
                <p style="margin-bottom: 1rem; color:var(--color-text-muted);">Please login to leave a comment.</p>
                <a href="login.php" class="btn btn-primary">Login</a>
            </div>
        <?php endif; ?>

        <div class="comments-list" style="display:flex; flex-direction:column; gap:1.5rem;">
            <div id="comments-list">
                <?php
                if (count($comments) > 0) {
                    $comment_tree = [];
                    foreach ($comments as $c) {
                        $pid = $c['parent_id'] ?? 0;
                        if (!isset($comment_tree[$pid])) $comment_tree[$pid] = [];
                        $comment_tree[$pid][] = $c;
                    }
                    require_once 'includes/comments_template.php';
                    render_comments($comment_tree, 0, 0);
                } else {
                    echo '<p style="color:var(--color-text-muted); font-style:italic;">No comments yet. Be the first to share your thoughts!</p>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>


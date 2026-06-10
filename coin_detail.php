<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

$symbol = $_GET['symbol'] ?? 'BINANCE:BTCUSDT';
$name = $_GET['name'] ?? 'BTC';

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
        <h1 style="color:var(--color-primary); margin:0;">
            <?= htmlspecialchars($name) ?> / USDT Market Detail
        </h1>
        <a href="index.php" class="btn btn-outline" style="border-color: rgba(255,255,255,0.2);"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

    <div class="card" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; padding:1rem; height: 70vh;">
        <!-- TradingView Widget BEGIN -->
        <div class="tradingview-widget-container" style="height:100%;width:100%">
          <div id="tradingview_advanced" style="height:calc(100% - 32px);width:100%"></div>
          <div class="tradingview-widget-copyright"><a href="https://www.tradingview.com/" rel="noopener nofollow" target="_blank"><span class="blue-text">Track all markets on TradingView</span></a></div>
          <script type="text/javascript" src="https://s3.tradingview.com/tv.js"></script>
          <script type="text/javascript">
          new TradingView.widget(
          {
          "autosize": true,
          "symbol": "<?= htmlspecialchars($symbol) ?>",
          "interval": "D",
          "timezone": "Etc/UTC",
          "theme": "dark",
          "style": "1",
          "locale": "en",
          "enable_publishing": false,
          "backgroundColor": "rgba(0, 0, 0, 0)",
          "gridColor": "rgba(255, 255, 255, 0.05)",
          "allow_symbol_change": true,
          "container_id": "tradingview_advanced"
        }
          );
          </script>
        </div>
        <!-- TradingView Widget END -->
    </div>

    <!-- Agent Analysis Section -->
    <div style="margin-top: 2rem; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; padding: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-robot" style="color: var(--color-primary);"></i> Somnia Agent Analysis
            </h2>
            <button id="btnAnalyze" class="btn btn-primary" onclick="analyzeMarket('<?= htmlspecialchars($name) ?>')" style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-search-dollar"></i> Analyze Market & Holders
            </button>
        </div>

        <div id="agentResult" style="display: none;">
            <div style="background: rgba(0,0,0,0.2); border-left: 4px solid var(--color-primary); padding: 1.5rem; border-radius: 4px; margin-bottom: 2rem;">
                <h3 style="margin-top: 0; display: flex; align-items: center; gap: 0.5rem;">
                    Market Trend: <span id="trendBadge" style="padding: 0.2rem 0.6rem; border-radius: 4px; font-size: 0.9rem;"></span>
                </h3>
                <div id="analysisText" style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 0;"></div>
            </div>

            <h3 style="margin-bottom: 1rem;">Top 10 Wallets (Holders)</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--color-border);">
                            <th style="padding: 1rem; color: var(--color-text-muted);">Rank</th>
                            <th style="padding: 1rem; color: var(--color-text-muted);">Wallet Address</th>
                            <th style="padding: 1rem; color: var(--color-text-muted);">Amount Held</th>
                        </tr>
                    </thead>
                    <tbody id="walletsList">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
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

async function analyzeMarket(coinName) {
    if (!window.ethereum) {
        alert("Please install MetaMask to use this feature.");
        return;
    }

    const btn = document.getElementById('btnAnalyze');
    const resultDiv = document.getElementById('agentResult');
    
    // Loading state
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting prompt...';
    btn.disabled = true;
    resultDiv.style.display = 'none';

    try {
        // Switch to Somnia Testnet
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: '0xc488' }], // 50312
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

        // 1. Get Prompts injected with real-time data
        const resp = await fetch(`api/get_analysis_prompt.php?coin=${encodeURIComponent(coinName)}`);
        const pData = await resp.json();
        if (!pData.success) {
            if(pData.error === 'You must be logged in.') window.location.href='login.php';
            throw new Error(pData.error);
        }

        if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
        
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Waiting for Signature...';
        
        const systemPrompt = pData.system;
        const userPrompt = pData.user;

        // 2. Setup Ethers
        if (typeof ensureSomniaNetwork === 'function') { await ensureSomniaNetwork(window.ethereum); }
        const provider = new ethers.providers.Web3Provider(window.ethereum);
        const signer = provider.getSigner();
        const platformContract = new ethers.Contract(platformAddress, platformAbi, signer);
        const agentIface = new ethers.utils.Interface(agentAbi);

        // 3. Encode payload
        const payload = agentIface.encodeFunctionData("inferChat", [
            ["system", "user"],
            [systemPrompt, userPrompt],
            false
        ]);

        // 4. Calculate deposit (Reserve + Reward for 3 validators)
        const reserve = await platformContract.getRequestDeposit();
        const reward = ethers.utils.parseEther("0.21"); // 0.07 STT * 3
        const deposit = reserve.add(reward);

        // Pre-check balance to prevent ugly estimateGas errors
        const userAddress = await signer.getAddress();
        const userBalance = await provider.getBalance(userAddress);
        const requiredBalance = deposit.add(ethers.utils.parseEther("0.005")); // Deposit + rough gas buffer

        if (userBalance.lt(requiredBalance)) {
            throw new Error(`Insufficient STT Balance! You need at least ${parseFloat(ethers.utils.formatEther(requiredBalance)).toFixed(3)} STT (Deposit + Gas) to run this Agent Analysis. Your current balance is ${parseFloat(ethers.utils.formatEther(userBalance)).toFixed(3)} STT.`);
        }

        // 5. Send transaction
        const tx = await platformContract.createRequest(
            agentId,
            "0x0000000000000000000000000000000000000000",
            "0x00000000",
            payload,
            { value: deposit }
        );

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Confirming Tx...';
        const receipt = await tx.wait();

        // 6. Find requestId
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

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agent Thinking (30-60s)...';

        // 7. Wait for RequestFinalized (Polling via RPC)
        let foundLog = null;
        const filter = platformContract.filters.RequestFinalized(reqId);
        
        for (let i = 0; i < 40; i++) { // Poll for up to ~80 seconds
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
        if (parsedFinalized.args.status !== 2) throw new Error("Agent execution failed on-chain.");

        // 8. Fetch finalizing TX to decode result
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Decoding Result...';
        const finalTx = await provider.getTransaction(foundLog.transactionHash);
        
        const decodedInput = platformContract.interface.decodeFunctionData("submitResponse", finalTx.data);
        const resultBytes = decodedInput.result;
        const decodedString = agentIface.decodeFunctionResult("inferChat", resultBytes)[0];

        // Clean up output
        let finalJsonStr = decodedString.replace(/[*—–]/g, '');
        finalJsonStr = finalJsonStr.replace(/```json/gi, '').replace(/```/g, '').trim();

        let data;
        try {
            data = JSON.parse(finalJsonStr);
        } catch(e) {
            console.error("JSON Parse Error:", finalJsonStr);
            throw new Error("Agent returned invalid JSON.");
        }

        // 9. UPDATE UI
        const trendBadge = document.getElementById('trendBadge');
        trendBadge.textContent = data.trend;
        if (data.trend.toLowerCase() === 'bullish') {
            trendBadge.style.background = 'rgba(0, 255, 0, 0.1)';
            trendBadge.style.color = '#00ff00';
        } else {
            trendBadge.style.background = 'rgba(255, 0, 0, 0.1)';
            trendBadge.style.color = '#ff3333';
        }

        document.getElementById('analysisText').innerHTML = marked.parse(data.analysis);

        const tbody = document.getElementById('walletsList');
        tbody.innerHTML = '';
        
        data.top_wallets.forEach((wallet, index) => {
            const tr = document.createElement('tr');
            tr.style.borderBottom = '1px solid rgba(255,255,255,0.05)';
            tr.innerHTML = `
                <td style="padding: 1rem;">#${index + 1}</td>
                <td style="padding: 1rem; font-family: monospace; color: var(--color-primary);">${wallet.address}</td>
                <td style="padding: 1rem;">${wallet.amount_held} ${coinName}</td>
            `;
            tbody.appendChild(tr);
        });

        resultDiv.style.display = 'block';

    } catch (err) {
        console.error("Agent Request Error:", err);
        let msg = err.message || 'An error occurred while contacting the Somnia Agent.';
        
        // Clean up ugly Ethers RPC errors
        if (msg.includes('UNPREDICTABLE_GAS_LIMIT') || msg.includes('execution reverted')) {
            msg = "Transaction failed. This usually means you don't have enough STT for gas, or the Agent network is currently busy.";
        } else if (msg.includes('user rejected')) {
            msg = "Transaction was canceled.";
        }

        alert(msg);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>


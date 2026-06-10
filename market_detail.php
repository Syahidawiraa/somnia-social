<?php
session_start();
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_GET['id'])) {
    echo "<div style='padding:4rem; text-align:center;'>Market ID not provided.</div>";
    require_once 'includes/footer.php';
    exit;
}

$market_id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM prediction_markets WHERE id = ?");
$stmt->execute([$market_id]);
$market = $stmt->fetch();

if (!$market) {
    echo "<div style='padding:4rem; text-align:center;'>Market not found.</div>";
    require_once 'includes/footer.php';
    exit;
}

// Ensure column agent_summary exists
try {
    $pdo->exec("ALTER TABLE prediction_markets ADD COLUMN agent_summary TEXT");
} catch (PDOException $e) {}

// Fetch positions
$stmt = $pdo->prepare("
    SELECT p.outcome, SUM(p.shares) as total_shares, u.username, u.avatar
    FROM prediction_positions p
    JOIN users u ON p.user_id = u.id
    WHERE p.market_id = ?
    GROUP BY p.user_id, p.outcome
    ORDER BY total_shares DESC
");
$stmt->execute([$market_id]);
$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$winners = [];
$losers = [];
$final_outcome = $market['final_outcome'];
$is_resolved = ($market['status'] === 'resolved');

$yes_total = 0;
$no_total = 0;

foreach ($positions as $pos) {
    if ($is_resolved) {
        if (strtoupper($pos['outcome']) === strtoupper($final_outcome)) {
            $winners[] = $pos;
        } else {
            $losers[] = $pos;
        }
    } else {
        // If not resolved, we just categorize them by YES or NO
        if (strtoupper($pos['outcome']) === 'YES') {
            $winners[] = $pos; // Let's call YES 'winners' array just for reuse
        } else {
            $losers[] = $pos;  // NO
        }
    }
    
    // Calculate totals for chart
    if (strtoupper($pos['outcome']) === 'YES') {
        $yes_total += $pos['total_shares'];
    } else if (strtoupper($pos['outcome']) === 'NO') {
        $no_total += $pos['total_shares'];
    }
}
?>

<div style="max-width:800px; margin:2rem auto; padding:2rem; background:var(--color-surface); border-radius:12px; border:1px solid var(--color-border);">
    <a href="community.php" style="color:var(--color-primary); text-decoration:none; margin-bottom:1rem; display:inline-block;">&larr; Back to Community</a>
    
    <h1 style="margin-top:1rem; font-size:2rem; margin-bottom:1rem;"><?= htmlspecialchars($market['title']) ?></h1>
    
    <div style="display:flex; gap:2rem; color:var(--color-text-muted); font-size:0.95rem; margin-bottom:2rem; flex-wrap:wrap;">
        <div><i class="fas fa-clock"></i> Ends: <?= date('M d, Y H:i', strtotime($market['end_date']) + 7*3600) ?> WIB</div>
        <div><i class="fas fa-link"></i> Oracle: <?= htmlspecialchars($market['oracle_source']) ?></div>
        <div><i class="fas fa-chart-bar"></i> Vol: $<?= number_format($market['total_volume'] ?? 0, 2) ?></div>
        <div><i class="fas fa-money-bill"></i> Liquidity: $<?= number_format($market['liquidity_pool'] ?? 0, 2) ?></div>
    </div>

    <?php if ($is_resolved): ?>
        <div style="background:rgba(0,255,204,0.1); border:1px solid rgba(0,255,204,0.3); border-radius:8px; padding:2rem; text-align:center; margin-bottom:2rem;">
            <h2 style="color:var(--color-primary); margin-top:0; font-size:2.5rem;"><?= htmlspecialchars($final_outcome) ?></h2>
            <p style="color:var(--color-text-muted); margin-bottom:0;">This market has officially resolved.</p>
        </div>
        
        <!-- Web3 Agent Commentary Box -->
        <div id="agent-commentary" style="background:#1a1a1a; border:1px dashed var(--color-primary); border-radius:8px; padding:1.5rem; margin-bottom:2rem; display:flex; gap:1.5rem; align-items:flex-start;">
            <div style="font-size:2rem; color:var(--color-primary);"><i class="fas fa-robot"></i></div>
            <div style="flex:1;">
                <h4 style="margin-top:0; margin-bottom:0.5rem; color:#fff;">Agent Commentary</h4>
                <?php if (!empty($market['agent_summary'])): ?>
                    <p style="color:#ddd; margin:0; line-height:1.6;"><?= nl2br(htmlspecialchars($market['agent_summary'])) ?></p>
                <?php else: ?>
                    <p id="agent-loading-text" style="color:#aaa; margin:0; line-height:1.6;">
                        <i class="fas fa-spinner fa-spin"></i> Somnia Agent is analyzing the results on-chain (this may take ~45s)...
                    </p>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <div style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:2rem; text-align:center; margin-bottom:2rem;">
            <h3 style="margin-top:0; margin-bottom:1rem;">Trading is Active</h3>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div style="display:flex; gap:0.5rem; justify-content:center;">
                    <button onclick="tradeMarket(<?= $market['id'] ?>, 'YES', <?= $market['yes_price'] ?? 0.5 ?>)" class="btn" style="flex:1; max-width:200px; background:#4ade80; color:#000; font-weight:bold;">Buy YES ($<?= number_format($market['yes_price'] ?? 0.5, 2) ?>)</button>
                    <button onclick="tradeMarket(<?= $market['id'] ?>, 'NO', <?= $market['no_price'] ?? 0.5 ?>)" class="btn" style="flex:1; max-width:200px; background:#f87171; color:#000; font-weight:bold;">Buy NO ($<?= number_format($market['no_price'] ?? 0.5, 2) ?>)</button>
                </div>
                <div style="margin-top: 1rem; text-align: center;">
                    <button onclick="askPredictorAgent(this, <?= $market['id'] ?>, `<?= htmlspecialchars($market['title'], ENT_QUOTES) ?>`)" class="btn btn-primary" style="font-size: 0.85rem; padding: 0.5rem 1rem; border-radius: 20px;">
                        <i class="fas fa-robot"></i> Ask Predictor Agent (0.21 STT)
                    </button>
                    <div class="agent-prediction-box" style="display: none; margin-top: 1rem; padding: 1rem; background: rgba(0,255,204,0.1); border: 1px solid var(--color-primary); border-radius: 8px; text-align: left; font-size: 0.9rem; color: #fff;"></div>
                </div>
            <?php else: ?>
                <div style="display:flex; gap:1rem; justify-content:center;">
                    <div style="padding:1rem 2rem; background:#fff; color:#000; font-weight:bold; border-radius:8px;">YES: $<?= number_format($market['yes_price'] ?? 0.5, 4) ?></div>
                    <div style="padding:1rem 2rem; background:#000; color:#fff; font-weight:bold; border-radius:8px; border:1px solid #444;">NO: $<?= number_format($market['no_price'] ?? 0.5, 4) ?></div>
                </div>
                <p style="color:#aaa; font-size:0.85rem; text-align:center; margin-top:1rem;">Login to trade on this market.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Outcome Chart -->
    <div style="background:rgba(255,255,255,0.02); border:1px solid var(--color-border); border-radius:8px; padding:1.5rem; margin-bottom:2rem;">
        <h3 style="margin-top:0; text-align:center; color:var(--color-text-muted);">Share Distribution</h3>
        <div style="display:flex; justify-content:center; align-items:center;">
            <div style="width: 250px; height: 250px;">
                <canvas id="outcomeChart"></canvas>
            </div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:2rem;">
        <!-- Winners / YES Column -->
        <div style="background:rgba(255,255,255,0.02); padding:1.5rem; border-radius:8px; border:1px solid var(--color-border);">
            <h3 style="margin-top:0; color:#4ade80; border-bottom:1px solid #333; padding-bottom:0.5rem;">
                <?= $is_resolved ? '🏆 Winners (' . $final_outcome . ')' : 'YES Holders' ?>
            </h3>
            <?php if (empty($winners)): ?>
                <p style="color:var(--color-text-muted); font-size:0.9rem;">No positions yet.</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($winners as $w): ?>
                        <li style="display:flex; justify-content:space-between; padding:0.5rem 0; border-bottom:1px solid #222;">
                            <span style="font-weight:bold;"><?= htmlspecialchars($w['username']) ?></span>
                            <span style="color:#aaa;"><?= number_format($w['total_shares']) ?> shares</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Losers / NO Column -->
        <div style="background:rgba(255,255,255,0.02); padding:1.5rem; border-radius:8px; border:1px solid var(--color-border);">
            <h3 style="margin-top:0; color:#f87171; border-bottom:1px solid #333; padding-bottom:0.5rem;">
                <?= $is_resolved ? '💔 Losers' : 'NO Holders' ?>
            </h3>
            <?php if (empty($losers)): ?>
                <p style="color:var(--color-text-muted); font-size:0.9rem;">No positions yet.</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($losers as $l): ?>
                        <li style="display:flex; justify-content:space-between; padding:0.5rem 0; border-bottom:1px solid #222;">
                            <span style="font-weight:bold;"><?= htmlspecialchars($l['username']) ?></span>
                            <span style="color:#aaa;"><?= number_format($l['total_shares']) ?> shares</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($is_resolved && empty($market['agent_summary'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    fetch('api/agent_market_summary.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ market_id: <?= $market_id ?> })
    })
    .then(res => res.json())
    .then(data => {
        let textEl = document.getElementById('agent-loading-text');
        if (data.success && data.summary) {
            textEl.innerHTML = data.summary.replace(/\n/g, '<br>');
            textEl.style.color = '#ddd';
        } else {
            textEl.innerHTML = 'Agent failed to generate summary: ' + (data.error || 'Unknown error');
            textEl.style.color = '#f87171';
        }
    })
    .catch(err => {
        document.getElementById('agent-loading-text').innerHTML = 'Network error contacting agent.';
        document.getElementById('agent-loading-text').style.color = '#f87171';
    });
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('outcomeChart').getContext('2d');
    const totalYes = <?= (float)$yes_total ?>;
    const totalNo = <?= (float)$no_total ?>;
    
    if (totalYes === 0 && totalNo === 0) {
        document.getElementById('outcomeChart').parentElement.innerHTML = '<div style="color:#aaa; text-align:center; padding-top:100px;">No shares traded yet.</div>';
        return;
    }

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['YES', 'NO'],
            datasets: [{
                data: [totalYes, totalNo],
                backgroundColor: ['#4ade80', '#f87171'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: '#ccc' }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.label + ': ' + context.raw.toLocaleString() + ' shares';
                        }
                    }
                }
            }
        }
    });
});
</script>

<!-- Custom Prompt Modal -->
<div id="somnia-prompt-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:99999; align-items:center; justify-content:center;">
    <div style="background:#1a1a1a; padding:2rem; border-radius:12px; width:90%; max-width:400px; border:1px solid #333;">
        <h3 style="margin-top:0; margin-bottom:1rem; font-size:1.2rem;">Invest in Prediction</h3>
        <p id="somnia-prompt-text" style="color:#aaa; margin-bottom:1.5rem; font-size:0.95rem;"></p>
        <input type="number" id="somnia-prompt-input" class="form-control" placeholder="Enter USDC amount" style="width:100%; box-sizing:border-box; margin-bottom:1.5rem;">
        <div style="display:flex; gap:1rem; justify-content:flex-end;">
            <button id="somnia-prompt-cancel" class="btn" style="background:#333; color:#fff;">Cancel</button>
            <button id="somnia-prompt-confirm" class="btn btn-primary">Confirm Bet</button>
        </div>
    </div>
</div>

<script>
function customPrompt(message) {
    return new Promise((resolve) => {
        const modal = document.getElementById('somnia-prompt-modal');
        const text = document.getElementById('somnia-prompt-text');
        const input = document.getElementById('somnia-prompt-input');
        const cancel = document.getElementById('somnia-prompt-cancel');
        const confirm = document.getElementById('somnia-prompt-confirm');

        text.textContent = message;
        input.value = '';
        modal.style.display = 'flex';
        input.focus();

        const close = (val) => {
            modal.style.display = 'none';
            cancel.onclick = null;
            confirm.onclick = null;
            resolve(val);
        };

        cancel.onclick = () => close(null);
        confirm.onclick = () => close(input.value);
    });
}

function customAlert(message) {
    return new Promise((resolve) => {
        const modal = document.getElementById('somnia-prompt-modal');
        const text = document.getElementById('somnia-prompt-text');
        const input = document.getElementById('somnia-prompt-input');
        const cancel = document.getElementById('somnia-prompt-cancel');
        const confirm = document.getElementById('somnia-prompt-confirm');

        text.textContent = message;
        input.style.display = 'none';
        cancel.style.display = 'none';
        confirm.textContent = 'OK';
        modal.style.display = 'flex';

        const close = () => {
            modal.style.display = 'none';
            input.style.display = 'block';
            cancel.style.display = 'block';
            confirm.textContent = 'Confirm Bet';
            confirm.onclick = null;
            resolve();
        };

        confirm.onclick = close;
    });
}

async function tradeMarket(market_id, outcome, price) {
    if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
    let amount = await customPrompt(`You are betting on ${outcome} at ~$${price.toFixed(4)}. How much USDC do you want to invest?`);
    if (!amount || isNaN(amount) || amount <= 0) return;
    
    try {
        let res = await fetch('api/trade_market.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ market_id, outcome, amount })
        });
        let data = await res.json();
        
        if (data.success) {
            await customAlert(`Success! You bought ${data.shares_bought} shares of ${outcome} at an average price of $${data.avg_price}. Spent: $${data.spent}. Refunded: $${data.refunded}`);
            window.location.reload();
        } else {
            await customAlert('Error: ' + data.error);
        }
    } catch (e) {
        await customAlert('An error occurred');
    }
}

const platformAddressAgent = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
const agentIdAgent = "12847293847561029384"; 

const platformAbiAgent = [
    "function createRequest(uint256 agentId, address callbackAddress, bytes4 callbackSelector, bytes calldata payload) payable returns (uint256)",
    "function getRequestDeposit() view returns (uint256)",
    "event RequestFinalized(uint256 indexed requestId, uint8 status)",
    "event RequestCreated(uint256 indexed requestId, uint256 indexed agentId, uint256 perAgentBudget, bytes payload, address[] subcommittee)",
    "function submitResponse(uint256 requestId, bytes result, uint256 receipt, bool success, uint256 executionCost)"
];

const agentAbiAgent = [
    "function inferChat(string[] roles, string[] messages, bool chainOfThought) returns (string)"
];

async function askPredictorAgent(btn, market_id, question) {
    if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
    if (typeof ethers === 'undefined' || !window.ethereum) {
        await customAlert("Please install MetaMask to use the Web3 Agent feature.");
        return;
    }

    let box = btn.nextElementSibling;
    
    if (box.style.display === 'block') {
        box.style.display = 'none';
        return;
    }

    let origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting prompt...';
    btn.disabled = true;

    try {
        try {
            await window.ethereum.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: '0xc488' }] });
        } catch (switchError) {
            if (switchError.code === 4902) {
                await window.ethereum.request({
                    method: 'wallet_addEthereumChain',
                    params: [{
                        chainId: '0xc488',
                        chainName: 'Somnia Testnet',
                        nativeCurrency: { name: 'STT', symbol: 'STT', decimals: 18 },
                        rpcUrls: ['https://dream-rpc.somnia.network'],
                        blockExplorerUrls: ['https://testnet.explorer.somnia.network']
                    }]
                });
            } else {
                throw switchError;
            }
        }

        let res = await fetch('api/predict_market.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question, get_prompt: true })
        });
        let data = await res.json();
        
        if (!data.success) {
            if(data.error === 'Unauthorized') window.location.href='login.php';
            throw new Error(data.error);
        }

        const systemPrompt = data.system;
        const userPrompt = data.user;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Waiting for Signature...';

        if (typeof ensureSomniaNetwork === 'function') { await ensureSomniaNetwork(window.ethereum); }
        const provider = new ethers.providers.Web3Provider(window.ethereum);
        const signer = provider.getSigner();
        const platformContract = new ethers.Contract(platformAddressAgent, platformAbiAgent, signer);
        const agentIface = new ethers.utils.Interface(agentAbiAgent);

        const payload = agentIface.encodeFunctionData("inferChat", [
            ["system", "user"],
            [systemPrompt, userPrompt],
            false
        ]);

        const reserve = await platformContract.getRequestDeposit();
        const reward = ethers.utils.parseEther("0.21"); 
        const deposit = reserve.add(reward);

        const userAddress = await signer.getAddress();
        const userBalance = await provider.getBalance(userAddress);
        const requiredBalance = deposit.add(ethers.utils.parseEther("0.005"));

        if (userBalance.lt(requiredBalance)) {
            throw new Error(`Insufficient STT Balance! You need at least ${parseFloat(ethers.utils.formatEther(requiredBalance)).toFixed(3)} STT (Deposit + Gas) to run this Agent Analysis.`);
        }

        const tx = await platformContract.createRequest(
            agentIdAgent,
            "0x0000000000000000000000000000000000000000",
            "0x00000000",
            payload,
            { value: deposit }
        );

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Confirming Tx...';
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
        if (!reqId) throw new Error("Request ID not found in logs.");

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agent Thinking (~45s)...';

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
        if (parsedFinalized.args.status !== 2) throw new Error("Agent execution failed on-chain.");

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Decoding Result...';
        const finalTx = await provider.getTransaction(foundLog.transactionHash);
        const decodedInput = platformContract.interface.decodeFunctionData("submitResponse", finalTx.data);
        const decodedString = agentIface.decodeFunctionResult("inferChat", decodedInput.result)[0];

        box.innerText = decodedString.replace(/```json/gi, '').replace(/```/g, '').trim();
        box.style.display = 'block';

    } catch (err) {
        console.error("Agent Request Error:", err);
        let msg = err.message || 'An error occurred while contacting the Somnia Agent.';
        
        if (msg.includes('UNPREDICTABLE_GAS_LIMIT') || msg.includes('execution reverted')) {
            msg = "Transaction failed. This usually means you don't have enough STT for gas, or the Agent network is currently busy.";
        } else if (msg.includes('user rejected')) {
            msg = "Transaction was canceled.";
        }

        await customAlert(msg);
    } finally {
        btn.innerHTML = origHtml;
        btn.disabled = false;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>



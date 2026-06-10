<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/roles.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';

$query = "
    SELECT u.*, COUNT(f.id) as post_count 
    FROM users u 
    LEFT JOIN community_feed f ON u.id = f.user_id 
    WHERE u.hide_from_leaderboard = 0 AND u.username != 'admin' AND u.role != 'admin'
";
$params = [];
if ($search) {
    $query .= " AND u.username LIKE :search ";
    $params[':search'] = $search . "%";
}

$query .= "
    GROUP BY u.id 
    ORDER BY 
        u.votes DESC,
        post_count DESC, 
        u.id ASC 
    LIMIT 100
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$top_100_creators = $stmt->fetchAll();


require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 8rem; padding-bottom: 4rem; position:relative;">
    <div class="eco-hero-bg"></div>

    <div class="eco-header">
        <h1 class="eco-title">Top 100 Creators</h1>
        <p class="eco-subtitle">
            The heartbeat of Somnia. See what the ecosystem is talking about and connect with the most active creators.
        </p>
    </div>

    <div style="margin-bottom: 2rem; display:flex; align-items:center;">
        <a href="community.php" class="btn" style="background:rgba(255,255,255,0.1); color:white; padding: 0.5rem 1rem; border-radius: 20px; text-decoration: none;">&larr; Back to Community</a>
    </div>

    <!-- Top 100 Section -->
    <?php if (count($top_100_creators) > 0): ?>
        <div class="eco-grid" id="creators-grid" style="margin-bottom: 4rem;">
            <?php foreach ($top_100_creators as $index => $creator): ?>
                <a href="user.php?username=<?= urlencode($creator['username']) ?>" class="eco-card" data-creator-id="<?= $creator['id'] ?>" style="flex-direction:row; align-items:center; height:auto; padding: 0.5rem; opacity: 0.9; transform: scale(0.98); transition: transform 0.3s ease, order 0.3s ease;">
                    <div class="creator-rank" style="font-weight: bold; font-size: 1.5rem; color: #666; width: 40px; text-align: center;">
                        #<?= $index + 1 ?>
                    </div>
                    <?php
                        $creatorClass100 = RoleStyles::getAvatarClass($creator['roles'] ?? '');
                    ?>
                    <div class="<?= $creatorClass100 ?>" style="width: 60px; height: 60px; margin: 1rem; flex-shrink: 0; background:#333; display:flex; align-items:center; justify-content:center; border-radius:50%;">
                        <?php if ($creator['avatar']): ?>
                            <img src="uploads/<?= htmlspecialchars($creator['avatar']) ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.5rem;">
                                <?= strtoupper(substr($creator['username'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="eco-card-info" style="padding: 1rem 1rem 1rem 0; flex: 1; min-width: 0; overflow: hidden;">
                        <h3 class="eco-card-title" style="margin-bottom: 0.3rem; font-size: 1.2rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($creator['username']) ?></h3>
                        <div style="color:var(--color-text-muted); font-size:0.85rem; margin-top:0.3rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <strong id="vote-count-<?= $creator['id'] ?>" style="color:var(--color-primary);"><?= number_format($creator['votes']) ?></strong> Votes &bull; <?= number_format($creator['post_count']) ?> Posts
                        </div>
                    </div>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $creator['id']): ?>
                        <div style="margin-left:auto; padding-right:0.5rem; position:relative; z-index:10; flex-shrink:0;">
                            <button type="button" class="btn vote-btn" data-id="<?= $creator['id'] ?>" style="font-size:0.75rem; font-weight:bold; padding:0.5rem 0.6rem; min-width:105px; text-align:center; background:rgba(0,255,204,0.1); border:1px solid var(--color-primary); color:var(--color-primary); border-radius:20px; cursor:pointer; transition:all 0.2s; white-space:nowrap;" onmouseover="this.style.background='var(--color-primary)'; this.style.color='#000';" onmouseout="this.style.background='rgba(0,255,204,0.1)'; this.style.color='var(--color-primary)';" onclick="event.preventDefault(); event.stopPropagation(); handleVote(this);">
                                Vote (0.1 STT)
                            </button>
                        </div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p style="color:var(--color-text-muted); text-align: center; font-size:1.1rem;">No top creators found.</p>
    <?php endif; ?>

</div>

<script>
async function handleVote(btn) {
    if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
    const creatorId = btn.getAttribute('data-id');
    const targetWallet = "0x1F4Fb56337b2F19b09FBD7156A6EF28417E67785";
    
    let web3Provider = await getPreferredProvider();
    if (!web3Provider) {
        web3Provider = await openWalletSelector();
        if (!web3Provider) return; // User cancelled
    }
    
    if (typeof web3Provider === 'undefined') {
        alert("A Web3 wallet extension is required to cast a vote.");
        return;
    }
    
    const originalText = btn.innerHTML;
    btn.innerHTML = 'Pending...';
    btn.disabled = true;
    
    try {
        if (typeof ensureSomniaNetwork === 'function') {
            await ensureSomniaNetwork(web3Provider);
        }
        const provider = new ethers.providers.Web3Provider(web3Provider, "any");
        await provider.send("eth_requestAccounts", []);
        const signer = provider.getSigner();
        
        const userAddress = await signer.getAddress();
        if (typeof CURRENT_USER_WALLET !== 'undefined' && CURRENT_USER_WALLET !== '' && userAddress.toLowerCase() !== CURRENT_USER_WALLET.toLowerCase()) {
            alert("Warning: The active account in your wallet extension does not match the wallet connected to your profile! Please switch accounts in your extension.");
            btn.innerHTML = originalText;
            btn.disabled = false;
            return;
        }
        
        btn.innerHTML = 'Waiting for confirmation...';
        
        const voteAmountWei = ethers.utils.parseEther("0.1");

        // 0.1 STT per vote
        const tx = await signer.sendTransaction({
            to: targetWallet,
            value: voteAmountWei
        });
        
        const receipt = await tx.wait();
        if (receipt.status !== 1) {
            throw new Error("Transaction failed on the blockchain.");
        }
        
        btn.innerHTML = 'Recording vote...';
        // Transaction succeeded. Now record vote in backend.
        const formData = new FormData();
        formData.append('target_id', creatorId);
        formData.append('tx_hash', tx.hash);
        
        const response = await fetch('api/vote.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.success) {
            btn.innerHTML = 'Voted!';
            btn.style.background = 'var(--color-primary)';
            btn.style.color = '#000';
            btn.onmouseout = null;
            btn.onmouseover = null;
            
            const countEl = document.getElementById('vote-count-' + creatorId);
            if (countEl) {
                countEl.innerText = parseInt(countEl.innerText.replace(/,/g, '')) + 1;
            }
        } else {
            alert("Vote recording failed: " + result.error);
            btn.disabled = false;
            btn.innerHTML = originalText;
            btn.style.background = 'rgba(0,255,204,0.1)';
            btn.style.color = 'var(--color-primary)';
        }
        
    } catch (err) {
        console.error(err);
        alert("Transaction failed or was rejected.");
        btn.disabled = false;
        btn.innerHTML = originalText;
        btn.style.background = 'rgba(0,255,204,0.1)';
        btn.style.color = 'var(--color-primary)';
    }
}

// Auto-refresh leaderboard every 5 seconds
setInterval(async () => {
    // Prevent refresh if a vote is currently in progress
    const isVoting = Array.from(document.querySelectorAll('.vote-btn')).some(b => 
        b.innerHTML.includes('Pending') || 
        b.innerHTML.includes('Waiting') || 
        b.innerHTML.includes('Recording')
    );
    if (isVoting) return;
    
    try {
        // Add cache-buster to prevent browser from returning old cached HTML
        const url = new URL(window.location.href);
        url.searchParams.set('_t', Date.now());
        
        const resp = await fetch(url.toString(), { cache: "no-store" });
        const text = await resp.text();
        const parser = new DOMParser();
        const doc = parser.parseFromString(text, 'text/html');
        const newGrid = doc.getElementById('creators-grid');
        const currentGrid = document.getElementById('creators-grid');
        
        if (newGrid && currentGrid) {
            currentGrid.innerHTML = newGrid.innerHTML;
        }
    } catch (e) {
        console.error("Auto-refresh failed:", e);
    }
}, 5000);
</script>

<?php require_once 'includes/footer.php'; ?>


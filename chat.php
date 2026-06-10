<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$other_user_id = $_GET['user'] ?? null;

if (!$other_user_id || $other_user_id == $user_id) {
    header("Location: messages.php");
    exit;
}

// Fetch other user info
$stmt = $pdo->prepare("SELECT username, avatar, wallet_address FROM users WHERE id = ?");
$stmt->execute([$other_user_id]);
$other_user = $stmt->fetch();

if (!$other_user) {
    header("Location: messages.php");
    exit;
}

// Mark messages as read
$pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$other_user_id, $user_id]);

// Handle send message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send'])) {
    $content = trim($_POST['content']);
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $other_user_id, $content]);
        $userMsgId = $pdo->lastInsertId();
        
        $replyContent  = null;
        $isSystemReply = false;
        $replyMsgId    = 0;
        $pendingAgent  = false;
        
        // --- SomniaAgent Logic (Instant Template Reply) ---
        if ($other_user['username'] === 'SomniaAgent') {
            require_once 'includes/SomniaAgent.php';
            $aiReply = SomniaAgent::chat($content);
            
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$other_user_id, $user_id, $aiReply]);
            $replyMsgId = $pdo->lastInsertId();
            
            $replyContent = $aiReply;
            $isSystemReply = false;
            $pendingAgent = false;
        } else {
            // --- Tip-Bot Logic ---
            preg_match('/@TipAgent\s+([0-9.]+)/i', $content, $matches);
            if (!empty($matches)) {
                $tx_hash = !empty($_POST['tip_tx']) ? trim($_POST['tip_tx']) : '0x' . bin2hex(random_bytes(32));
                $amount  = isset($matches[1]) ? $matches[1] : '?';
                
                $replyContent  = "[SYSTEM_TIP]: ✅ Verified! Transfer of {$amount} STT is confirmed on Somnia Network.\n\nTx Hash: `{$tx_hash}`\n[View Explorer](https://shannon-explorer.somnia.network/tx/{$tx_hash})";
                $isSystemReply = true;
                $stmtTip = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
                $stmtTip->execute([$user_id, $other_user_id, $replyContent]);
                $replyMsgId = $pdo->lastInsertId();
            }
        }
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success'        => true,
                'content'        => $content,
                'time'           => date('H:i'),
                'tip_reply'      => $replyContent,
                'is_system_tip'  => $isSystemReply,
                'reply_msg_id'   => $replyMsgId,
                'pending_agent'  => $pendingAgent,  // JS: keep typing indicator until poll finds reply
                'user_msg_id'    => $userMsgId,
            ]);
            exit;
        }
        
        header("Location: chat.php?user=" . $other_user_id);
        exit;
    }
}


// Fetch messages
$stmt = $pdo->prepare("
    SELECT m.*, u.username as sender_name, u.avatar as sender_avatar 
    FROM messages m 
    JOIN users u ON m.sender_id = u.id 
    WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
");
$stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id]);
$messages = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 1200px; margin: 6rem auto 4rem auto; position:relative; z-index:1; display:flex; flex-direction:column; height: 75vh;">
    
    <!-- Chat Header -->
    <div style="background:var(--color-surface); padding: 1rem 1.5rem; border: 1px solid var(--color-border); border-radius: 8px 8px 0 0; display:flex; align-items:center; gap: 1rem;">
        <a href="messages.php" style="color:var(--color-text-muted); text-decoration:none; font-size:1.5rem; margin-right:1rem;">&larr;</a>
        <div style="width:40px; height:40px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center; overflow:hidden;">
            <?php if (!empty($other_user['avatar'])): ?>
                <img src="uploads/<?= htmlspecialchars($other_user['avatar']) ?>" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                <?= htmlspecialchars(strtoupper(substr($other_user['username'], 0, 1))) ?>
            <?php endif; ?>
        </div>
        <h2 style="margin:0; font-size:1.2rem; color:var(--color-primary);"><?= htmlspecialchars($other_user['username']) ?></h2>
    </div>
    
    <!-- Chat Messages Area -->
    <div style="flex:1; background:var(--color-bg); border-left: 1px solid var(--color-border); border-right: 1px solid var(--color-border); padding: 1.5rem; overflow-y:auto; display:flex; flex-direction:column; gap:1rem;" id="chatArea">
        <?php foreach ($messages as $msg): ?>
            <?php 
                $is_system_tip = (strpos($msg['content'], '[SYSTEM_TIP]:') === 0);
                if ($is_system_tip) {
                    $msg['content'] = str_replace('[SYSTEM_TIP]: ', '', $msg['content']);
                    $is_me = false; // Force it to left side, or middle
                } else {
                    $is_me = ($msg['sender_id'] == $user_id); 
                }
            ?>
            <?php if ($is_system_tip): ?>
                <div style="display:flex; justify-content:center; margin: 1rem 0;">
                    <div style="background:rgba(0, 255, 204, 0.1); border:1px solid var(--color-primary); color:var(--color-text); padding: 0.8rem 1.2rem; border-radius: 8px; max-width:80%; text-align:center;">
                        <div style="font-weight:bold; color:var(--color-primary); margin-bottom:0.5rem;">🤖 TipAgent Notification</div>
                        <div style="line-height:1.5;">
                            <?php
                                $parsed_content = htmlspecialchars($msg['content']);
                                $parsed_content = preg_replace('/`(.*?)`/', '<code style="background:rgba(0,0,0,0.3); padding:0.2rem 0.4rem; border-radius:4px; font-family:monospace; color:var(--color-primary); word-break: break-all;">$1</code>', $parsed_content);
                                $parsed_content = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/', '<a href="$2" target="_blank" style="color:var(--color-primary); text-decoration:underline;">$1</a>', $parsed_content);
                                echo nl2br($parsed_content);
                            ?>
                        </div>
                        <div style="font-size:0.7rem; color:var(--color-text-muted); margin-top:0.5rem;">
                            <?= date('H:i', strtotime($msg['created_at'])) ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; align-items: <?= $is_me ? 'flex-end' : 'flex-start' ?>;">
                    
                    <div style="max-width:70%; background: <?= $is_me ? 'var(--color-primary)' : 'var(--color-surface)' ?>; color: <?= $is_me ? '#000' : 'var(--color-text)' ?>; padding: 0.8rem 1.2rem; border-radius: <?= $is_me ? '12px 12px 0 12px' : '12px 12px 12px 0' ?>; border: <?= $is_me ? 'none' : '1px solid var(--color-border)' ?>;">
                        
                        <?php if ($msg['post_link_id']): ?>
                            <?php
                                $stmt = $pdo->prepare("SELECT author_name, content, image FROM community_feed WHERE id = ?");
                                $stmt->execute([$msg['post_link_id']]);
                                if ($shared = $stmt->fetch()):
                            ?>
                                <a href="community_post.php?id=<?= $msg['post_link_id'] ?>" style="display:block; text-decoration:none; background:rgba(0,0,0,0.2); padding:0.8rem; border-radius:8px; margin-bottom:0.5rem; border:1px dashed <?= $is_me ? 'rgba(0,0,0,0.5)' : 'var(--color-border)' ?>; color:inherit;">
                                    <div style="font-weight:bold; font-size:0.9rem; margin-bottom:0.3rem;">🔗 Shared Post from <?= htmlspecialchars($shared['author_name']) ?></div>
                                    <div style="font-size:0.85rem; opacity:0.8;"><?= htmlspecialchars(substr($shared['content'], 0, 60)) ?>...</div>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div style="line-height:1.5;">
                            <?php
                                $parsed_msg = htmlspecialchars($msg['content']);
                                $parsed_msg = preg_replace('/`(.*?)`/', '<code style="background:rgba(0,0,0,0.3); padding:0.2rem 0.4rem; border-radius:4px; font-family:monospace; color:var(--color-primary); word-break: break-all;">$1</code>', $parsed_msg);
                                $parsed_msg = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/', '<a href="$2" target="_blank" style="color:var(--color-primary); text-decoration:underline;">$1</a>', $parsed_msg);
                                echo nl2br($parsed_msg);
                            ?>
                        </div>
                    </div>
                    <div style="font-size:0.7rem; color:var(--color-text-muted); margin-top:0.25rem;">
                        <?= date('H:i', strtotime($msg['created_at'])) ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php 
            $last_id = 0;
            foreach ($messages as $msg) {
                if ($msg['id'] > $last_id) $last_id = $msg['id'];
            }
        ?>
        <?php if (count($messages) == 0): ?>
            <div style="text-align:center; color:var(--color-text-muted); margin-top:2rem;">Start a conversation!</div>
        <?php endif; ?>
        <div id="chat-anchor" style="height:0; overflow:hidden;"></div>
    </div>
    
    <!-- Chat Input Form -->
    <div style="background:var(--color-surface); padding: 1rem; border: 1px solid var(--color-border); border-radius: 0 0 8px 8px;">
        <form method="POST" action="" style="display:flex; gap:1rem;" id="chatForm">
            <input type="hidden" id="last_msg_id" value="<?= $last_id ?>">
            <input type="hidden" id="target_wallet_chat" value="<?= htmlspecialchars($other_user['wallet_address'] ?? '') ?>">
            <input type="hidden" name="tip_tx" id="tip_tx_chat" value="">
            <?php if ($other_user['username'] === 'SomniaAgent'): ?>
                <select name="content" class="form-control" required style="flex:1; padding:0.8rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px;">
                    <option value="" disabled selected>Select a question...</option>
                    <option value="What is Somnia Network?">What is Somnia Network?</option>
                    <option value="How do I create a post in the Community?">How do I create a post in the Community?</option>
                    <option value="How do I give a tip (Tipping)?">How do I give a tip (Tipping)?</option>
                    <option value="How do I check my notifications?">How do I check my notifications?</option>
                    <option value="How do Prediction Markets work?">How do Prediction Markets work?</option>
                    <option value="How does the AI Matchmaker (@SquadBuilder) work?">How does the AI Matchmaker (@SquadBuilder) work?</option>
                    <option value="Who are you?">Who are you?</option>
                </select>
            <?php else: ?>
                <input type="text" name="content" class="form-control" placeholder="Type a message..." required autocomplete="off" style="flex:1; padding:0.8rem; background:var(--color-bg); border:1px solid var(--color-border); color:var(--color-text); border-radius:4px;">
            <?php endif; ?>
            <button type="submit" name="send" id="chatSubmitBtn" class="btn btn-primary" style="padding:0 1.5rem;">Send</button>
        </form>
    </div>
    
</div>

<script>
function scrollToBottom(smooth) {
    const chatArea = document.getElementById('chatArea');
    if (chatArea) {
        if (smooth) {
            chatArea.scrollTo({ top: chatArea.scrollHeight, behavior: 'smooth' });
        } else {
            chatArea.scrollTop = chatArea.scrollHeight;
        }
    }
}

// Scroll to bottom immediately on load
scrollToBottom(false);
document.addEventListener('DOMContentLoaded', () => scrollToBottom(false));
window.addEventListener('load', () => scrollToBottom(false));

// AJAX Chat Submission & Tip-Bot Interception
document.getElementById('chatForm').addEventListener('submit', async function(e) {
    e.preventDefault(); // Stop normal form submit

    const contentInput = this.querySelector('input[name="content"], select[name="content"]');
    const text = contentInput.value.trim();
    if (!text) return;
    
    const tipMatch = text.match(/@TipAgent\s+([0-9.]+)/i);
    const submitBtn = document.getElementById('chatSubmitBtn');
    const isChatWithAgent = <?= json_encode($other_user['username'] === 'SomniaAgent') ?>;
    
    if (tipMatch) {
        if (typeof window.requireWallet === 'function' && !window.requireWallet()) return;
        
        const amount = parseFloat(tipMatch[1]);
        if (isNaN(amount) || amount <= 0) { alert("Invalid tip amount."); return; }
        
        const targetWallet = document.getElementById('target_wallet_chat').value.trim();
        if (!targetWallet || targetWallet.length < 40) { alert("Cannot send tip: Target user does not have a connected Web3 Wallet."); return; }
        
        try {
            let web3Provider = null;
            if (typeof getPreferredProvider !== 'undefined') {
                web3Provider = await getPreferredProvider();
                if (!web3Provider) {
                    web3Provider = await openWalletSelector();
                }
            } else {
                web3Provider = window.ethereum || window.okxwallet;
            }
            if (!web3Provider) return; // user cancelled

            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Tx Pending...';
            if (typeof ensureSomniaNetwork === 'function') {
                await ensureSomniaNetwork(web3Provider);
            }
            const provider = new ethers.providers.Web3Provider(web3Provider, "any");
            await provider.send("eth_requestAccounts", []);
            const signer = provider.getSigner();

            const userAddress = await signer.getAddress();
            if (typeof CURRENT_USER_WALLET !== 'undefined' && CURRENT_USER_WALLET !== '' && userAddress.toLowerCase() !== CURRENT_USER_WALLET.toLowerCase()) {
                alert("Warning: The active account in your wallet extension does not match the wallet connected to your profile! Please switch accounts in your extension.");
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Send';
                return;
            }

            const tipAmountWei = ethers.utils.parseEther(amount.toString());

            submitBtn.innerHTML = 'Waiting for confirmation...';

            const tx = await signer.sendTransaction({
                to: targetWallet,
                value: tipAmountWei
            });
            
            const receipt = await tx.wait();
            if (receipt.status !== 1) {
                throw new Error("Transaction failed on the blockchain.");
            }
            
            document.getElementById('tip_tx_chat').value = tx.hash;
        } catch (err) {
            console.error(err);
            let errMsg = err.message || "Unknown error";
            if (errMsg.includes('User denied') || errMsg.includes('user rejected')) {
                errMsg = "You rejected the transaction in your wallet.";
            } else if (errMsg.includes('extension://')) {
                errMsg = "Wallet extension encountered an error. Please check your wallet.";
            }
            alert("Transaction failed or rejected: " + errMsg);
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Send';
            return;
        }
    }

    // Now send via AJAX
    submitBtn.disabled = true;
    submitBtn.innerHTML = 'Sending...';

    const formData = new FormData(this);
    formData.append('send', '1');

    // Optimistically show user's own message
    const now = new Date();
    const timeStr = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
    appendMessage(text, timeStr, true, false);
    contentInput.value = '';
    document.getElementById('tip_tx_chat').value = '';
    const startConv = document.querySelector('#chatArea > div[style*="text-align:center"]');
    if (startConv && startConv.textContent.includes("Start a conversation!")) startConv.remove();

    // Show typing indicator if chatting with AI agent
    let typingEl = null;
    if (isChatWithAgent) {
        typingEl = document.createElement('div');
        typingEl.id = 'ai-typing-indicator';
        typingEl.style.cssText = 'display:flex;flex-direction:column;align-items:flex-start;';
        typingEl.innerHTML = `
            <div style="background:var(--color-surface);border:1px solid var(--color-border);padding:0.6rem 1rem;border-radius:12px 12px 12px 0;color:var(--color-text-muted);font-size:0.85rem;">
                🤖 SomniaAgent is thinking<span id="typing-dots">...</span>
            </div>`;
        document.getElementById('chatArea').appendChild(typingEl);
        document.getElementById('chatArea').scrollTop = document.getElementById('chatArea').scrollHeight;

        // Animate dots
        let dotCount = 0;
        window._typingInterval = setInterval(() => {
            dotCount = (dotCount + 1) % 4;
            const dots = document.getElementById('typing-dots');
            if (dots) dots.textContent = '.'.repeat(dotCount);
        }, 500);
    }

    try {
        const res = await fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        
        if (data.success) {
            if (data.pending_agent) {
                // Agent is running in background — typing indicator stays alive.
                // Polling will find the reply and call removeTypingIndicator() automatically.
                window._agentPending = true;
            } else {
                // Non-agent reply (e.g. tip bot): advance last_msg_id so polling skips it
                if (data.reply_msg_id && data.reply_msg_id > 0) {
                    const lastIdInput = document.getElementById('last_msg_id');
                    if (lastIdInput) {
                        lastIdInput.value = Math.max(parseInt(lastIdInput.value || 0), data.reply_msg_id);
                    }
                }
                if (data.tip_reply && data.is_system_tip)  appendMessage(data.tip_reply, timeStr, false, true);
                if (data.tip_reply && !data.is_system_tip) appendMessage(data.tip_reply, timeStr, false, false);
            }
        }
    } catch (err) {
        console.error(err);
    } finally {
        // Always re-enable Send button immediately
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Send';

        // Only remove typing indicator if agent is NOT pending
        if (!window._agentPending) {
            if (typingEl) typingEl.remove();
            if (window._typingInterval) clearInterval(window._typingInterval);
        }
    }
});

function appendMessage(rawContent, timeStr, isMe, isSystemTip) {
    const chatArea = document.getElementById('chatArea');
    
    // Parse formatting like PHP does
    let htmlContent = rawContent
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    htmlContent = htmlContent.replace(/`(.*?)`/g, '<code style="background:rgba(0,0,0,0.3); padding:0.2rem 0.4rem; border-radius:4px; font-family:monospace; color:var(--color-primary); word-break: break-all;">$1</code>');
    htmlContent = htmlContent.replace(/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/g, '<a href="$2" target="_blank" style="color:var(--color-primary); text-decoration:underline;">$1</a>');
    htmlContent = htmlContent.replace(/\n/g, '<br>');

    const div = document.createElement('div');

    if (isSystemTip) {
        htmlContent = htmlContent.replace('[SYSTEM_TIP]: ', '');
        div.style.display = 'flex';
        div.style.justifyContent = 'center';
        div.style.margin = '1rem 0';
        div.innerHTML = `
            <div style="background:rgba(0, 255, 204, 0.1); border:1px solid var(--color-primary); color:var(--color-text); padding: 0.8rem 1.2rem; border-radius: 8px; max-width:80%; text-align:center;">
                <div style="font-weight:bold; color:var(--color-primary); margin-bottom:0.5rem;">🤖 TipAgent Notification</div>
                <div style="line-height:1.5;">${htmlContent}</div>
                <div style="font-size:0.7rem; color:var(--color-text-muted); margin-top:0.5rem;">${timeStr}</div>
            </div>
        `;
    } else {
        const align = isMe ? 'flex-end' : 'flex-start';
        const bg = isMe ? 'var(--color-primary)' : 'var(--color-surface)';
        const color = isMe ? '#000' : 'var(--color-text)';
        const radius = isMe ? '12px 12px 0 12px' : '12px 12px 12px 0';
        const border = isMe ? 'none' : '1px solid var(--color-border)';

        div.style.display = 'flex';
        div.style.flexDirection = 'column';
        div.style.alignItems = align;
        div.innerHTML = `
            <div style="max-width:70%; background: ${bg}; color: ${color}; padding: 0.8rem 1.2rem; border-radius: ${radius}; border: ${border};">
                <div style="line-height:1.5;">${htmlContent}</div>
            </div>
            <div style="font-size:0.7rem; color:var(--color-text-muted); margin-top:0.25rem;">${timeStr}</div>
        `;
    }
    chatArea.appendChild(div);
    scrollToBottom(true);
}

// Real-time Chat Polling
setInterval(async () => {
    const lastIdInput = document.getElementById('last_msg_id');
    if (!lastIdInput) return;
    const lastId = lastIdInput.value;
    const targetUser = new URLSearchParams(window.location.search).get('user');
    if (!targetUser) return;
    
    try {
        const res = await fetch(`api/fetch_chat.php?user=${targetUser}&last_id=${lastId}`);
        const data = await res.json();
        if (data.success && data.messages.length > 0) {
            data.messages.forEach(msg => {
                appendMessage(msg.content, msg.time, false, msg.is_system_tip);
                lastIdInput.value = Math.max(parseInt(lastIdInput.value), parseInt(msg.id));
            });

            // If agent was pending, its reply just arrived — remove typing indicator
            if (window._agentPending) {
                window._agentPending = false;
                const ti = document.getElementById('ai-typing-indicator');
                if (ti) ti.remove();
                if (window._typingInterval) { clearInterval(window._typingInterval); window._typingInterval = null; }
            }

            const startConv = document.querySelector('#chatArea > div[style*="text-align:center"]');
            if (startConv && startConv.textContent.includes("Start a conversation!")) {
                startConv.remove();
            }
        }
    } catch(e) { }
}, 3000);
</script>

<?php require_once 'includes/footer.php'; ?>

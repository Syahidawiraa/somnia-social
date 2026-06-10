<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get followers count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$stmt->execute([$user_id]);
$followers_count = $stmt->fetchColumn();

// Get following count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
$stmt->execute([$user_id]);
$following_count = $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bio = $_POST['bio'] ?? '';
    $username = trim($_POST['username'] ?? $user['username']);
    $email = trim($_POST['email'] ?? $user['email']);
    $new_password = $_POST['new_password'] ?? '';
    
    if (empty($username) || empty($email)) {
        $error = "Username and Email cannot be empty.";
    }
    
    if (!$error && $username != $user['username']) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) $error = "Username already taken.";
    }
    if (!$error && $email != $user['email']) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $error = "Email already in use.";
    }
    
    // Handle avatar upload
    $avatar_name = null;
    if (!$error && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['avatar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $avatar_name = uniqid() . '_avatar.' . $ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], 'uploads/' . $avatar_name)) {
                if ($user['avatar'] && file_exists('uploads/' . $user['avatar'])) {
                    @unlink('uploads/' . $user['avatar']);
                }
            }
        } else {
            $error = "Image format not supported.";
        }
    }

    // Process Roles
    $posted_roles = $_POST['roles'] ?? [];
    if (!is_array($posted_roles)) $posted_roles = [];
    $allowed_roles = ['Somnia Guardian', 'Builder', 'OG Somniac', 'Art Core'];
    $final_roles = [];
    foreach ($posted_roles as $r) {
        if (in_array($r, $allowed_roles)) {
            $final_roles[] = $r;
        }
    }
    // Preserve Somnia Team if they already have it
    $current_roles = explode(',', $user['roles'] ?? '');
    if (in_array('Somnia Team', $current_roles)) {
        $final_roles[] = 'Somnia Team';
    }
    $roles_string = implode(',', $final_roles);

    if (!empty($new_password)) {
        $current_password = $_POST['current_password'] ?? '';
        if (empty($current_password)) {
            $error = "You must enter your current password to set a new password.";
        } else if (!password_verify($current_password, $user['password'])) {
            $error = "Current password is incorrect.";
        }
    }

    if (!$error) {
        $updates = ["bio = ?", "username = ?", "email = ?", "roles = ?"];
        $params = [$bio, $username, $email, $roles_string];
        
        if ($avatar_name) {
            $updates[] = "avatar = ?";
            $params[] = $avatar_name;
        }
        
        if (!empty($new_password)) {
            $updates[] = "password = ?";
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        $params[] = $user_id;
        
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['username'] = $username;
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }

    // AJAX Response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        if ($error) {
            echo json_encode(['success' => false, 'message' => $error]);
        } else {
            $avatar_url = $user['avatar'] ? (strpos($user['avatar'], 'http') === 0 ? $user['avatar'] : 'uploads/' . $user['avatar']) : null;
            echo json_encode(['success' => true, 'message' => $success, 'new_avatar' => $avatar_url]);
        }
        exit;
    }
}

require_once 'includes/header.php';
?>
<style>
.profile-container {
    max-width: 600px;
    margin: 4rem auto;
    background: var(--color-surface);
    padding: 2rem;
    border-radius: 8px;
    border: 1px solid var(--color-border);
}
.profile-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.profile-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--color-primary);
}
.profile-info h2 {
    margin: 0 0 0.5rem 0;
    color: var(--color-text);
}
.profile-info p {
    margin: 0;
    color: var(--color-text-muted);
}
.form-group {
    margin-bottom: 1.5rem;
}
.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
}
.form-control {
    width: 100%;
    padding: 0.75rem;
    background: var(--color-bg);
    border: 1px solid var(--color-border);
    border-radius: 4px;
    color: var(--color-text);
}
</style>

<div class="profile-container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem; flex-wrap:wrap; gap:1rem;">
        <h1 style="color:var(--color-primary); margin:0;">Account Settings</h1>
        <a href="user.php?username=<?= urlencode($user['username']) ?>" class="btn btn-outline" style="border-color: rgba(255,255,255,0.2); display:flex; align-items:center; gap:0.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            View Public Profile
        </a>
    </div>
    
    <div class="profile-header" style="flex-wrap: wrap;">
        <?php 
            $avatarClass = '';
            if (!empty($user['roles'])) {
                $avatarClass = RoleStyles::getAvatarClass($user['roles']);
            }
        ?>
        <div class="<?= $avatarClass ?>" style="width: 100px; height: 100px; border-radius: 50%; background:#333; display:flex; align-items:center; justify-content:center; font-size:2rem; flex-shrink: 0;">
        <?php if ($user['avatar']): ?>
            <img src="uploads/<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
        <?php else: ?>
            <div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff;">
                <?= strtoupper(substr($user['username'], 0, 1)) ?>
            </div>
        <?php endif; ?>
        </div>
        
        <div class="profile-info" style="flex:1; min-width:250px;">
            <h2><?= htmlspecialchars($user['username']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <p style="font-size:0.8rem; margin-top:5px;">Joined: <?= !empty($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'Recently' ?></p>
            
            <div style="display:flex; gap:1.5rem; margin-top: 1rem;">
                <div><strong style="color:var(--color-primary); font-family:monospace; font-size:1.1rem;"><?= number_format($followers_count ?? 0) ?></strong> <span style="font-size:0.85rem; color:var(--color-text-muted);">Followers</span></div>
                <div><strong style="color:var(--color-primary); font-family:monospace; font-size:1.1rem;"><?= number_format($following_count ?? 0) ?></strong> <span style="font-size:0.85rem; color:var(--color-text-muted);">Following</span></div>
            </div>
        </div>
        
        <div style="text-align:right;">
            <p style="margin: 0 0 0.5rem 0; font-size: 0.9rem; color: var(--color-text-muted);">Web3 Wallet</p>
            <?php if (!empty($user['wallet_address'])): ?>
                <div style="display:flex; flex-direction:column; align-items:flex-end; gap:0.5rem;">
                    <div style="display:inline-flex; align-items:center; gap:0.5rem; background:rgba(0,255,204,0.1); border:1px solid var(--color-primary); padding:0.5rem 1rem; border-radius:8px; color:var(--color-primary); font-family:monospace;" id="walletAddressDisplay">
                        <span style="width:8px; height:8px; border-radius:50%; background:var(--color-primary); box-shadow:0 0 5px var(--color-primary);"></span>
                        <?= substr($user['wallet_address'], 0, 6) . '...' . substr($user['wallet_address'], -4) ?>
                    </div>
                    <div id="usdcBalanceDisplay" style="margin-top: 0.2rem; font-family: monospace; color: var(--color-primary); background:rgba(0,0,0,0.2); padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.85rem;">
                        USDC Balance: <span id="usdcBalanceValue">$<?= number_format($user['balance_usdc'] ?? 0, 2) ?></span>
                    </div>
                    <button type="button" id="btnDisconnectWallet" class="btn btn-sm btn-outline" style="font-size:0.75rem; padding:0.3rem 0.6rem; border-color:var(--color-border); color:var(--color-text-muted); position:relative; z-index:10; cursor:pointer;" onclick="disconnectWallet()">Change / Disconnect</button>
                    <input type="hidden" name="wallet_address" value="<?= htmlspecialchars($user['wallet_address']) ?>">
                </div>
            <?php else: ?>
                <button type="button" id="btnConnectWallet" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:0.5rem; font-weight:bold;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12h.01"/></svg> Connect Wallet
                </button>
                <input type="hidden" name="wallet_address" value="">
            <?php endif; ?>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" style="background:rgba(255,51,51,0.1); border:1px solid #ff3333; color:#ff3333; padding:1rem; border-radius:4px; margin-bottom:1rem;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success" style="background:rgba(0,255,0,0.1); border:1px solid #00ff00; color:#00ff00; padding:1rem; border-radius:4px; margin-bottom:1rem;">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" id="profileForm">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>

        <div class="form-group">
            <label for="current_password">Current Password <small style="color:var(--color-text-muted);">(Required to change password)</small></label>
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Enter current password...">
                <span id="pwdStatus" style="font-size:1.2rem; display:none;"></span>
            </div>
        </div>

        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Enter new password...">
        </div>

        <div class="form-group">
            <label for="avatar">Change Avatar (Optional)</label>
            <input type="file" id="avatar" name="avatar" class="form-control" accept="image/*">
        </div>
        
        <div class="form-group">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" class="form-control" rows="4" placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
        </div>
        
        <div class="form-group">
            <label>Roles (Select all that apply)</label>
            <div style="display:flex; flex-wrap:wrap; gap:1rem; margin-top:0.5rem;">
                <?php
                $user_roles = explode(',', $user['roles'] ?? '');
                $available_roles = ['Somnia Guardian', 'Builder', 'OG Somniac', 'Art Core'];
                foreach ($available_roles as $r) {
                    $checked = in_array($r, $user_roles) ? 'checked' : '';
                    echo '<label style="display:inline-flex; align-items:center; gap:0.5rem; font-weight:normal; background:var(--color-surface); padding:0.5rem 1rem; border-radius:20px; border:1px solid var(--color-border); cursor:pointer;">';
                    echo '<input type="checkbox" name="roles[]" value="'.htmlspecialchars($r).'" '.$checked.'>';
                    echo htmlspecialchars($r);
                    echo '</label>';
                }
                
                // Show Somnia Team if they have it, but disabled
                if (in_array('Somnia Team', $user_roles)) {
                    echo '<label style="display:inline-flex; align-items:center; gap:0.5rem; font-weight:normal; background:rgba(0,255,204,0.1); color:var(--color-primary); padding:0.5rem 1rem; border-radius:20px; border:1px solid var(--color-primary); cursor:not-allowed;">';
                    echo '<input type="checkbox" checked disabled>';
                    echo 'Somnia Team';
                    echo '</label>';
                } else {
                    echo '<label style="display:inline-flex; align-items:center; gap:0.5rem; font-weight:normal; background:rgba(255,255,255,0.05); color:#666; padding:0.5rem 1rem; border-radius:20px; border:1px dashed #666; cursor:not-allowed;" title="Given by Admin only">';
                    echo '<input type="checkbox" disabled>';
                    echo 'Somnia Team';
                    echo '</label>';
                }
                ?>
            </div>
        </div>

        <div class="form-group" style="margin-top:2rem;">
            <button type="submit" id="btnSaveProfile" class="btn btn-primary" style="width:100%; padding:1rem; font-size:1.1rem;">Save Profile Changes</button>
        </div>

    </form>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/5.7.2/ethers.umd.min.js"></script>
<script>
// Web3 Modal function removed
async function disconnectWallet() {
    const confirmed = await showConfirmModal(
        'Disconnect Wallet',
        'Are you sure you want to disconnect your wallet? You will need to reconnect it to use Web3 features.',
        'Disconnect'
    );
    if (!confirmed) return;
    
    const btnDisconnect = document.getElementById('btnDisconnectWallet');
    if (!btnDisconnect) return;

    const originalHTML = btnDisconnect.innerHTML;
    btnDisconnect.innerHTML = 'Disconnecting...';
    btnDisconnect.disabled = true;
    
    try {
        const res = await fetch('api/disconnect_wallet.php', {
            method: 'POST'
        });
        const data = await res.json();
        if (data.success) {
            localStorage.removeItem('preferredWallet');
            window.location.reload();
        } else {
            alert(data.error || 'Failed to disconnect wallet.');
            btnDisconnect.innerHTML = originalHTML;
            btnDisconnect.disabled = false;
        }
    } catch (error) {
        console.error('Disconnect Error:', error);
        alert('Error: Could not disconnect wallet.');
        btnDisconnect.innerHTML = originalHTML;
        btnDisconnect.disabled = false;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const btnConnect = document.getElementById('btnConnectWallet');
    if (btnConnect) {
        btnConnect.addEventListener('click', async function() {
            const web3Provider = await openWalletSelector();
            if (!web3Provider) return; // User cancelled
            
            if (typeof web3Provider === 'undefined') {
                alert('A Web3 wallet (like MetaMask or OKX Wallet) is required to connect.');
                return;
            }
            
            const originalHTML = btnConnect.innerHTML;
            btnConnect.innerHTML = 'Connecting...';
            btnConnect.disabled = true;
                
            try {
                // Force Web3 Wallet to show account selection prompt
                await web3Provider.request({
                    method: 'wallet_requestPermissions',
                    params: [{ eth_accounts: {} }]
                });
                
                // Request accounts
                const accounts = await web3Provider.request({ method: 'eth_requestAccounts' });
                const address = accounts[0];
                
                // Switch to Somnia Testnet if needed
                try {
                    const chainId = await web3Provider.request({ method: 'eth_chainId' });
                    if (chainId !== '0xc488') {
                        await web3Provider.request({
                            method: 'wallet_switchEthereumChain',
                            params: [{ chainId: '0xc488' }],
                        });
                    }
                } catch (switchError) {
                    if (switchError.code === 4902) {
                        await web3Provider.request({
                            method: 'wallet_addEthereumChain',
                            params: [{
                                chainId: '0xc488',
                                chainName: 'Somnia Network Testnet',
                                rpcUrls: ['https://dream-rpc.somnia.network/'],
                                nativeCurrency: { name: 'STT', symbol: 'STT', decimals: 18 },
                                blockExplorerUrls: ['https://somnia-testnet.socialscan.io/']
                            }]
                        });
                    }
                }
                
                // Send to backend
                const res = await fetch('api/connect_wallet.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ wallet_address: address })
                });
                const data = await res.json();
                
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.error || 'Failed to link wallet.');
                    btnConnect.innerHTML = originalHTML;
                    btnConnect.disabled = false;
                }
                
            } catch (error) {
                console.error('Wallet Error:', error);
                alert('Error: ' + (error.message || 'Connection failed or rejected.'));
                btnConnect.innerHTML = originalHTML;
                btnConnect.disabled = false;
            }
        });
    }

    // Profile Form Logic
    const profileForm = document.getElementById('profileForm');
    const pwdInput = document.getElementById('current_password');
    const pwdStatus = document.getElementById('pwdStatus');
    let pwdValid = false;
    let pwdCheckTimeout = null;

    if (profileForm) {
        profileForm.dataset.initialState = new URLSearchParams(new FormData(profileForm)).toString();
        profileForm.addEventListener('input', function() {
            const currentData = new FormData(profileForm);
            let hasRealChanges = false;
            const initParams = new URLSearchParams(profileForm.dataset.initialState);
            
            for (let [key, value] of currentData.entries()) {
                if (key === 'current_password' || key === 'new_password') {
                    if (value.trim() !== '') hasRealChanges = true;
                    continue;
                }
                if (value instanceof File) {
                    if (value.size > 0) hasRealChanges = true;
                    continue;
                }
                if (initParams.get(key) !== value) {
                    hasRealChanges = true;
                }
            }
        });
        
        // Handle AJAX form submission
        profileForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSaveProfile');
            const origText = btn.innerHTML;
            btn.innerHTML = 'Saving...';
            btn.disabled = true;
            
            try {
                const formData = new FormData(this);
                const res = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                
                let notifArea = document.getElementById('profile-notif-area');
                if (!notifArea) {
                    notifArea = document.createElement('div');
                    notifArea.id = 'profile-notif-area';
                    notifArea.style.marginBottom = '1.5rem';
                    notifArea.style.padding = '1rem';
                    notifArea.style.borderRadius = '8px';
                    this.insertBefore(notifArea, this.firstChild);
                }
                
                if (data.success) {
                    notifArea.style.background = 'rgba(0, 255, 204, 0.1)';
                    notifArea.style.border = '1px solid var(--color-primary)';
                    notifArea.style.color = 'var(--color-primary)';
                    notifArea.innerHTML = data.message;
                    
                    // Update avatar previews
                    if (data.new_avatar) {
                        const img = document.querySelector('.avatar-preview img');
                        if(img) img.src = data.new_avatar;
                        
                        const navImg = document.querySelector('#nav-user img');
                        if(navImg) navImg.src = data.new_avatar;
                    }
                    
                    // Update username in navbar
                    const navUserSpan = document.querySelector('#nav-user > div:nth-child(2) > div:first-child');
                    if(navUserSpan && formData.get('username')) {
                        navUserSpan.innerText = formData.get('username');
                    }
                    
                    // Update internal dataset
                    this.dataset.initialState = new URLSearchParams(formData).toString();
                } else {
                    notifArea.style.background = 'rgba(239, 68, 68, 0.1)';
                    notifArea.style.border = '1px solid #ef4444';
                    notifArea.style.color = '#ef4444';
                    notifArea.innerHTML = data.message;
                }
                
                setTimeout(() => notifArea.remove(), 5000);
            } catch(err) {
                console.error(err);
            }
            
            btn.innerHTML = origText;
            btn.disabled = false;
        });

        if (pwdInput) {
            pwdInput.addEventListener('input', function() {
                const val = this.value;
                if (!val) {
                    pwdStatus.style.display = 'none';
                    return;
                }
                clearTimeout(pwdCheckTimeout);
                pwdStatus.style.display = 'inline';
                pwdStatus.innerHTML = '⏳';
                
                pwdCheckTimeout = setTimeout(async () => {
                    try {
                        const res = await fetch('api/check_password.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ password: val })
                        });
                        const data = await res.json();
                        if (data.success) {
                            pwdStatus.innerHTML = '✅';
                            pwdStatus.style.color = 'green';
                            pwdValid = true;
                        } else {
                            pwdStatus.innerHTML = '❌';
                            pwdStatus.style.color = 'red';
                            pwdValid = false;
                        }
                    } catch (e) {
                        pwdStatus.innerHTML = '⚠️';
                        pwdValid = false;
                    }
                }, 500);
            });
        }
    }
    

});
</script>

<?php require_once 'includes/footer.php'; ?>
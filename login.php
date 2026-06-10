<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

// Basic Rate Limiting for Login
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_last_attempt'] = time();
}

if ($_SESSION['login_attempts'] >= 5 && (time() - $_SESSION['login_last_attempt']) < 900) { // 15 mins block
    $error = "Too many failed login attempts. Please try again in 15 minutes.";
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['is_agent']) && $user['is_agent'] == 1) {
                $error = "Bot/Agent accounts cannot log in.";
            } else {
                if ($user['is_verified'] == 0) {
                    $_SESSION['verify_email'] = $user['email'];
                    header("Location: verify_otp.php");
                    exit;
                }
                $_SESSION['login_attempts'] = 0; // Reset on success
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                header("Location: index.php");
                exit;
            }
        } else {
            $_SESSION['login_attempts']++;
            $_SESSION['login_last_attempt'] = time();
            $error = "Invalid email or password.";
        }
    }
}

$hide_footer = true;
$hide_navbar = true;
require_once 'includes/header.php';
?>

<style>
.auth-split-layout {
    display: flex;
    min-height: 100vh;
    background: #000;
}
.auth-left {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 2rem;
    padding-top: 15vh;
}
.auth-right {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 2rem;
}
.giant-logo {
    font-size: clamp(10rem, 30vw, 35rem);
    font-weight: 900;
    line-height: 1;
    color: transparent;
    -webkit-text-stroke: 2px rgba(255, 255, 255, 0.15);
    user-select: none;
    font-family: monospace;
    letter-spacing: -0.05em;
}
.auth-form-wrapper {
    max-width: 450px;
    width: 100%;
}
.auth-form-wrapper h1 {
    font-size: 4.5rem;
    font-weight: 800;
    margin-bottom: 3rem;
    line-height: 1.1;
    letter-spacing: -0.03em;
    color: #e7e9ea;
}
.auth-form-wrapper h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 2rem;
    color: #e7e9ea;
}
.form-group {
    margin-bottom: 1.5rem;
}
.form-group label {
    display: none;
}
.form-control {
    width: 100%;
    padding: 1.2rem 1rem;
    font-size: 1.1rem;
    background: transparent;
    border: 1px solid #333;
    border-radius: 4px;
    color: #fff;
    transition: border-color 0.2s;
}
.form-control:focus {
    border-color: var(--color-primary);
    outline: none;
}
.btn-block {
    display: block;
    width: 100%;
    text-align: center;
    padding: 1rem;
    margin-top: 1rem;
    font-size: 1.1rem;
    font-weight: bold;
    border-radius: 9999px; /* Pill shape */
    background: #fff;
    color: #000;
    border: none;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-block:hover {
    background: #e6e6e6;
}
.btn-block:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.divider {
    display: flex;
    align-items: center;
    text-align: center;
    margin: 1.5rem 0;
    color: #71767b;
}
.divider::before, .divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #333;
}
.divider::before { margin-right: .5em; }
.divider::after { margin-left: .5em; }
.auth-links {
    margin-top: 2rem;
    font-size: 1rem;
    color: #71767b;
}
.auth-links a {
    color: var(--color-primary);
    text-decoration: none;
}
.auth-links a:hover {
    text-decoration: underline;
}
.password-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}
.password-wrapper input {
    padding-right: 3.5rem;
}
.toggle-password {
    position: absolute;
    right: 1rem;
    background: none;
    border: none;
    color: #71767b;
    cursor: pointer;
    font-size: 0.9rem;
    padding: 0;
}
.toggle-password:hover {
    color: #e7e9ea;
}

@media (max-width: 1000px) {
    .auth-split-layout {
        flex-direction: column-reverse;
        padding-top: 2rem;
    }
    .auth-right {
        padding: 0;
        min-height: 20vh;
    }
    .giant-logo {
        font-size: 8rem;
    }
    .auth-form-wrapper h1 {
        font-size: 3rem;
        margin-bottom: 2rem;
    }
}

.fade-out-up {
    animation: fadeOutUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes fadeOutUp {
    0% { opacity: 1; transform: translateY(0) scale(1); }
    100% { opacity: 0; transform: translateY(-40px) scale(0.95); filter: blur(10px); }
}
</style>

<div class="auth-split-layout">
    <div class="auth-left">
        <div class="auth-form-wrapper">
            <h1>Welcome to Somnia Social.</h1>
            <h2>Connect your world.</h2>

            <?php if ($error): ?>
                <div class="alert alert-error" style="background:rgba(255,51,51,0.1); border:1px solid #ff3333; color:#ff3333; padding:1rem; border-radius:4px; margin-bottom:1rem;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="email">Email or username</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Email or username" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                        <button type="button" class="toggle-password" data-target="password">Show</button>
                    </div>
                </div>
                <div style="text-align:right; margin-bottom: 2rem;">
                    <a href="forgot_password.php" style="color:var(--color-primary); text-decoration:none; font-size:0.9rem; font-weight:bold;">Forgot Password?</a>
                </div>

                <button type="submit" class="btn btn-block" id="loginBtn" disabled>Login</button>
            </form>

            <div class="divider">or</div>

            <button type="button" class="btn btn-block" id="walletLoginBtn" style="background:#1a1a1a; color:#fff; border:1px solid #333; display:flex; justify-content:center; align-items:center; gap:0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12h.01"/></svg>
                Login with Web3 Wallet
            </button>

            <div class="auth-links">
                Don't have an account? <a href="register.php">Sign up</a>
            </div>
        </div>
    </div>
    <div class="auth-right">
        <div class="giant-logo">{s}</div>
    </div>
</div>

<script>
(function() {
    const form = document.getElementById('loginForm');
    const btn = document.getElementById('loginBtn');
    const inputs = form.querySelectorAll('input[required]');

    if (form && btn) {
        function checkInputs() {
            let allFilled = true;
            inputs.forEach(input => {
                if (input.value.trim() === '') allFilled = false;
            });
            btn.disabled = !allFilled;
        }
        inputs.forEach(input => input.addEventListener('input', checkInputs));
        checkInputs();

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const originalText = btn.innerHTML;
            btn.innerHTML = 'Authenticating...';
            btn.style.opacity = '0.7';
            btn.style.pointerEvents = 'none';

            const formData = new FormData(form);

            try {
                const response = await fetch('', {
                    method: 'POST',
                    body: formData,
                    redirect: 'follow'
                });

                if (response.url.includes('index.php')) {
                    btn.innerHTML = 'Access Granted!';
                    btn.style.opacity = '1';
                    btn.style.background = '#00ffcc';
                    btn.style.color = '#000';

                    document.querySelector('.auth-split-layout').classList.add('fade-out-up');
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 500);
                } else {
                    const html = await response.text();
                    document.open();
                    document.write(html);
                    document.close();
                }
            } catch(err) {
                form.submit();
            }
        });
    }

    const toggleBtns = document.querySelectorAll('.toggle-password');
    toggleBtns.forEach(tbtn => {
        tbtn.addEventListener('click', function(e) {
            e.preventDefault();
            const targetInput = document.getElementById(this.getAttribute('data-target'));
            if (targetInput) {
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    this.textContent = 'Hide';
                } else {
                    targetInput.type = 'password';
                    this.textContent = 'Show';
                }
            }
        });
    });

    const walletBtn = document.getElementById('walletLoginBtn');
    if (walletBtn) {
        walletBtn.addEventListener('click', async function() {
            const web3Provider = await openWalletSelector();
            if (!web3Provider) return; // User cancelled

            if (typeof web3Provider === 'undefined') {
                alert('A Web3 wallet (like MetaMask or OKX Wallet) is required to connect.');
                return;
            }

            const originalHTML = walletBtn.innerHTML;
            walletBtn.innerHTML = 'Connecting...';
            walletBtn.disabled = true;

            try {
                // Force Web3 Wallet to show account selection prompt
                await web3Provider.request({
                    method: 'wallet_requestPermissions',
                    params: [{ eth_accounts: {} }]
                });

                // Request accounts
                const accounts = await web3Provider.request({ method: 'eth_requestAccounts' });
                const address = accounts[0];

                // Send address to backend to login
                const res = await fetch('api/login_wallet.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ wallet_address: address })
                });
                const data = await res.json();

                if (data.success) {
                    walletBtn.innerHTML = 'Access Granted!';
                    walletBtn.style.background = '#00ffcc';
                    walletBtn.style.color = '#000';
                    document.querySelector('.auth-split-layout').classList.add('fade-out-up');
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 500);
                } else {
                    alert(data.error || 'Failed to login with wallet.');
                    walletBtn.innerHTML = originalHTML;
                    walletBtn.disabled = false;
                }
            } catch (error) {
                console.error('Wallet Error:', error);
                alert('Error: ' + (error.message || 'Connection failed or rejected.'));
                walletBtn.innerHTML = originalHTML;
                walletBtn.disabled = false;
            }
        });
    }
})();
</script>

<?php require_once 'includes/footer.php'; ?>
